<?php

namespace App\Livewire\Accounting;

use App\Actions\CancelSupplierPayment;
use App\Actions\RecordSupplierPayment;
use App\Models\LedgerEntry;
use App\Models\MerchantPaymentMethod;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use App\Support\CsvDownload;
use App\Support\Money;
use DomainException;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Comptes à payer (#132, ADR 0016) : les factures fournisseur qui ont un solde dû, les escomptes de paiement rapide
 * qui arrivent à échéance, et les paiements, que l'on enregistre en les répartissant sur les factures ou que l'on
 * annule.
 */
class Payables extends Component
{
    /** Nombre de jours avant l'échéance d'un escompte à partir duquel la facture est mise en évidence. */
    public const DISCOUNT_WARNING_DAYS = 7;

    #[Url(as: 'supplier')]
    public string $supplierFilter = '';

    public bool $showPayment = false;

    public ?int $paymentSupplierId = null;

    public string $paidOn = '';

    /** Mode de paiement marchand (#172) : son compte est crédité par le paiement. */
    public string $methodId = '';

    public string $reference = '';

    public string $amountCad = '';

    /** @var array<int, string> Montant payé par facture, en dollars de la devise du fournisseur. */
    public array $amounts = [];

    /** @var array<int, bool> Escompte appliqué par facture. */
    public array $discounts = [];

    public bool $showCancel = false;

    public ?int $cancellingId = null;

    public string $cancellationReason = '';

    public function openPayment(Supplier $supplier): void
    {
        $this->authorize('supplier_payments.create');

        $this->resetValidation();
        $this->paymentSupplierId = $supplier->id;
        $this->paidOn = today()->toDateString();
        $this->methodId = (string) $this->defaultMethod($supplier)?->id;
        $this->reference = '';
        $this->amountCad = '';
        $this->amounts = [];
        $this->discounts = [];

        foreach ($this->unpaidInvoices($supplier->id) as $invoice) {
            $this->amounts[$invoice->id] = '';
            $this->discounts[$invoice->id] = false;
        }

        $this->showPayment = true;
    }

    /**
     * Paie le solde dû d'une facture, moins son escompte s'il s'applique encore à la date du paiement.
     */
    public function payInFull(int $invoiceId): void
    {
        $invoice = $this->unpaidInvoices((int) $this->paymentSupplierId)->firstWhere('id', $invoiceId);

        if ($invoice === null) {
            return;
        }

        $date = Carbon::canBeCreatedFromFormat($this->paidOn, 'Y-m-d') ? Carbon::parse($this->paidOn) : today();
        $this->discounts[$invoiceId] = $invoice->discountAvailableOn($date);
        $this->amounts[$invoiceId] = $invoice->balanceDue()->minus($this->discounts[$invoiceId] ? $invoice->discount_amount : Money::zero())->toDecimal();
    }

    public function savePayment(): void
    {
        $this->authorize('supplier_payments.create');

        $supplier = Supplier::query()->findOrFail($this->paymentSupplierId);

        $this->validate([
            'paidOn' => ['required', 'date'],
            'methodId' => ['required', 'integer', Rule::in($this->methodsFor($supplier)->modelKeys())],
            'reference' => ['nullable', 'string', 'max:100'],
            'amounts.*' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'amountCad' => [$supplier->conversionRate() === '1' ? 'nullable' : 'required', 'numeric', 'min:0', 'max:999999999'],
        ]);

        $allocations = [];

        foreach ($this->amounts as $invoiceId => $amount) {
            $allocations[(int) $invoiceId] = ['amount' => Money::tryParse($amount) ?? Money::zero(), 'discount' => (bool) ($this->discounts[$invoiceId] ?? false)];
        }

        try {
            app(RecordSupplierPayment::class)->handle(
                auth()->user(),
                $supplier,
                MerchantPaymentMethod::query()->findOrFail($this->methodId),
                Carbon::parse($this->paidOn),
                $this->reference,
                $allocations,
                Money::tryParse($this->amountCad) ?? Money::zero(),
            );
        } catch (DomainException $e) {
            $this->addError('amounts', $e->getMessage());

            return;
        }

        $this->showPayment = false;

        Flux::toast(text: __('Paiement enregistré.'), variant: 'success');
    }

    /**
     * Marque payée hors de l'application une facture d'avant la tenue des paiements (sans écriture au grand livre).
     */
    public function markPaidOutside(SupplierInvoice $invoice): void
    {
        $this->authorize('supplier_payments.create');

        try {
            $invoice->markPaidOutside(auth()->user());
        } catch (DomainException $e) {
            Flux::toast(text: $e->getMessage(), variant: 'danger');

            return;
        }

        Flux::toast(text: __('Facture :number marquée payée hors de l\'application.', ['number' => $invoice->invoice_number]), variant: 'success');
    }

    public function openCancel(SupplierPayment $payment): void
    {
        $this->authorize('supplier_payments.create');

        $this->resetValidation();
        $this->cancellingId = $payment->id;
        $this->cancellationReason = '';
        $this->showCancel = true;
    }

    public function cancelPayment(): void
    {
        $this->authorize('supplier_payments.create');

        $this->validate(['cancellationReason' => ['required', 'string', 'max:255']]);

        try {
            app(CancelSupplierPayment::class)->handle(auth()->user(), SupplierPayment::query()->findOrFail($this->cancellingId), $this->cancellationReason);
        } catch (DomainException $e) {
            $this->addError('cancellationReason', $e->getMessage());

            return;
        }

        $this->showCancel = false;

        Flux::toast(text: __('Paiement annulé.'), variant: 'success');
    }

    /**
     * Modes actifs offerts pour payer un fournisseur : ceux de l'encaisse USD ne servent qu'aux fournisseurs en devise.
     *
     * @return Collection<int, MerchantPaymentMethod>
     */
    private function methodsFor(Supplier $supplier): Collection
    {
        $isForeign = $supplier->conversionRate() !== '1';

        return MerchantPaymentMethod::query()->active()->with('ledgerAccount')->orderBy('name')->get()
            ->filter(fn (MerchantPaymentMethod $method): bool => $isForeign || ! $method->isUsd())
            ->values();
    }

    /**
     * Mode proposé à l'ouverture : pour un fournisseur en devise, un mode de l'encaisse USD; sinon le chèque, ou le
     * premier mode offert.
     */
    private function defaultMethod(Supplier $supplier): ?MerchantPaymentMethod
    {
        $methods = $this->methodsFor($supplier);

        return ($supplier->conversionRate() !== '1' ? $methods->first(fn (MerchantPaymentMethod $method): bool => $method->isUsd()) : null)
            ?? $methods->firstWhere('code', 'cheque')
            ?? $methods->first();
    }

    /**
     * Factures avec un solde dû, du fournisseur donné ou de tous, les plus anciennes d'abord.
     *
     * @return Collection<int, SupplierInvoice>
     */
    private function unpaidInvoices(?int $supplierId = null): Collection
    {
        return SupplierInvoice::query()
            ->unpaid()
            ->with(['supplier.currency', 'paymentAllocations.payment'])
            ->when($supplierId !== null, fn (Builder $query) => $query->where('supplier_id', $supplierId))
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->get();
    }

    /**
     * Factures ouvertes par fournisseur (filtre de fournisseur appliqué), avec l'échéance de l'escompte et le solde dû
     * en devise et en CAD.
     */
    public function export(): StreamedResponse
    {
        $rows = $this->unpaidInvoices(filled($this->supplierFilter) ? (int) $this->supplierFilter : null)
            ->sortBy(fn (SupplierInvoice $invoice): string => $invoice->supplier->name.'|'.$invoice->invoice_date->toDateString())
            ->map(fn (SupplierInvoice $invoice): array => [
                $invoice->supplier->name,
                $invoice->invoice_number,
                $invoice->invoice_date->toDateString(),
                $invoice->discountAvailableOn(today()) ? $invoice->discount_due_date->toDateString() : '',
                $invoice->discountAvailableOn(today()) ? CsvDownload::decimal($invoice->discount_amount) : '',
                $invoice->supplier->currencyCode(),
                CsvDownload::decimal($invoice->netTotal()),
                CsvDownload::decimal($invoice->balanceDue()),
                str_replace('.', ',', $invoice->exchange_rate),
                CsvDownload::decimal($invoice->balanceDue()->multiply($invoice->exchange_rate)),
            ])->values()->all();

        return CsvDownload::make('comptes-a-payer_'.today()->toDateString().'.csv', [
            __('Fournisseur'), __('Facture'), __('Date'), __('Escompte d\'ici le'), __('Escompte'), __('Devise'),
            __('Montant net'), __('Solde dû'), __('Taux'), __('Solde dû (CAD)'),
        ], $rows);
    }

    public function render(): View
    {
        $invoices = $this->unpaidInvoices(filled($this->supplierFilter) ? (int) $this->supplierFilter : null);
        $paymentSupplier = $this->paymentSupplierId ? Supplier::with('currency')->find($this->paymentSupplierId) : null;

        return view('livewire.accounting.payables', [
            'invoicesBySupplier' => $invoices->groupBy('supplier_id'),
            'totalCad' => Money::sum($invoices->map(fn (SupplierInvoice $invoice): Money => $invoice->balanceDue()->multiply($invoice->exchange_rate))->all()),
            'warningDate' => today()->addDays(self::DISCOUNT_WARNING_DAYS),
            'canViewInvoices' => auth()->user()->can('invoices.view'),
            'postedInvoiceIds' => LedgerEntry::query()
                ->where('reference_type', (new SupplierInvoice)->getMorphClass())
                ->whereIn('reference_id', $invoices->modelKeys())
                ->pluck('reference_id')
                ->flip(),
            'suppliers' => Supplier::query()->whereIn('id', SupplierInvoice::query()->select('supplier_id'))->orderBy('name')->get(),
            'payments' => SupplierPayment::query()
                ->with(['supplier.currency', 'account', 'method', 'allocations.invoice'])
                ->when(filled($this->supplierFilter), fn (Builder $query) => $query->where('supplier_id', (int) $this->supplierFilter))
                ->latest('paid_on')
                ->latest('id')
                ->limit(25)
                ->get(),
            'paymentSupplier' => $paymentSupplier,
            'paymentInvoices' => $this->showPayment ? $this->unpaidInvoices($this->paymentSupplierId) : new Collection,
            'methods' => $this->showPayment && $paymentSupplier ? $this->methodsFor($paymentSupplier) : new Collection,
        ])->layout('layouts.app', ['title' => __('Comptes à payer')]);
    }
}
