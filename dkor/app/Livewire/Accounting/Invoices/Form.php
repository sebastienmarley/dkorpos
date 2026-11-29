<?php

namespace App\Livewire\Accounting\Invoices;

use App\Enums\ReceptionStatus;
use App\Enums\SupplierOrderStatus;
use App\Enums\SupplierType;
use App\Models\Reception;
use App\Models\ReceptionLine;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierOrder;
use App\Models\SupplierOrderLine;
use App\Support\Money;
use DomainException;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Saisie (ou consultation) de la facture d'une réception de produits ou d'une commande de services complétée.
 */
class Form extends Component
{
    public ?Reception $reception = null;

    public ?SupplierOrder $order = null;

    public string $invoiceNumber = '';

    public string $invoiceDate = '';

    public string $freightFee = '0';

    public string $customsFee = '0';

    /** @var array<string, string> Montant par taxe (TPS, TVQ…), en dollars. */
    public array $taxAmounts = [];

    public string $creditNoteNumber = '';

    public string $creditReceivedAt = '';

    public string $invoiceTotal = '';

    /** @var array<int, string> Coût réel par ligne (de réception ou de commande de services). */
    public array $unitCosts = [];

    public function mount(?Reception $reception = null, ?SupplierOrder $order = null): void
    {
        if ($reception !== null) {
            abort_unless($reception->status === ReceptionStatus::Completed, 404);
        } else {
            abort_unless(
                $order !== null
                && $order->type === SupplierType::Service
                && in_array($order->status, [SupplierOrderStatus::Received, SupplierOrderStatus::Invoiced], true),
                404,
            );
        }

        $this->reception = $reception;
        $this->order = $order;
        $this->invoiceDate = now()->toDateString();

        foreach ($this->lines() as $line) {
            $this->unitCosts[$line->id] = $line->unit_cost->toDecimal();
        }

        $store = ($reception ?? $order)->store ?? auth()->user()->store;
        $this->taxAmounts = $store?->applicableTaxNames()->mapWithKeys(fn (string $name): array => [$name => '0'])->all() ?? [];
    }

    public function save(): void
    {
        $this->authorize('invoices.create');

        $this->validate([
            'invoiceNumber' => [
                'required', 'string', 'max:100',
                Rule::unique('supplier_invoices', 'invoice_number')->where('supplier_id', $this->supplier()->id),
            ],
            'invoiceDate' => ['required', 'date'],
            'freightFee' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'customsFee' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'taxAmounts.*' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'invoiceTotal' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'unitCosts.*' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ]);

        $details = [
            'invoice_number' => $this->invoiceNumber,
            'invoice_date' => $this->invoiceDate,
            'freight_fee' => $this->freightFee,
            'customs_fee' => $this->customsFee,
            'taxes' => $this->taxAmounts,
            'invoice_total' => $this->invoiceTotal,
        ];

        try {
            if ($this->reception) {
                SupplierInvoice::record($this->reception, $details, $this->unitCosts, auth()->id());
            } else {
                SupplierInvoice::recordForOrder($this->order, $details, $this->unitCosts, auth()->id());
            }
        } catch (DomainException $e) {
            Flux::toast(text: $e->getMessage(), variant: 'danger');

            return;
        }

        $this->reception?->unsetRelation('invoice');
        $this->order?->refresh()->unsetRelation('supplierInvoice');

        Flux::toast(text: __('Facture enregistrée.'), variant: 'success');
    }

    /**
     * Inscrit la note de crédit reçue du fournisseur pour les articles manquants de la facture.
     */
    public function recordCreditNote(): void
    {
        $this->authorize('invoices.edit');

        $this->validate([
            'creditNoteNumber' => ['required', 'string', 'max:100'],
            'creditReceivedAt' => ['required', 'date'],
        ]);

        $invoice = $this->reception ? $this->reception->invoice()->firstOrFail() : $this->order->supplierInvoice()->firstOrFail();

        try {
            $invoice->recordCreditNote($this->creditNoteNumber, Carbon::parse($this->creditReceivedAt));
        } catch (DomainException $e) {
            Flux::toast(text: $e->getMessage(), variant: 'danger');

            return;
        }

        $this->reset(['creditNoteNumber', 'creditReceivedAt']);
        Flux::toast(text: __('Note de crédit enregistrée.'), variant: 'success');
    }

    public function taxTotal(): Money
    {
        return Money::sum(array_map(fn (string $amount): Money => Money::tryParse($amount) ?? Money::zero(), array_values($this->taxAmounts)));
    }

    private function supplier(): Supplier
    {
        return $this->reception ? $this->reception->supplier : $this->order->supplier;
    }

    /**
     * Lignes à facturer: lignes de réception encore comptées, ou lignes actives d'une commande de services.
     *
     * @return Collection<int, ReceptionLine>|Collection<int, SupplierOrderLine>
     */
    private function lines(): Collection
    {
        if ($this->reception) {
            return $this->reception->invoiceableLines()->with(['product', 'orderLine.order', 'orderLine.product'])->get()->toBase();
        }

        return $this->order->lines()->get()
            ->reject(fn (SupplierOrderLine $line) => $line->status->isClosed())
            ->values()
            ->toBase();
    }

    public function render(): View
    {
        $document = $this->reception ?? $this->order;
        $invoice = $this->reception
            ? $this->reception->invoice()->with(['lines.receptionLine.orderLine', 'taxLines', 'paymentAllocations.payment.method'])->first()
            : $this->order->supplierInvoice()->with(['lines.orderLine', 'taxLines', 'paymentAllocations.payment.method'])->first();
        $lines = $this->lines();

        return view('livewire.accounting.invoices.form', [
            'number' => $document->number,
            'supplier' => $this->supplier(),
            'isService' => $this->reception === null,
            'documentDate' => $this->reception
                ? ($this->reception->completed_at ?? $this->reception->received_at)
                : ($this->order->received_at ?? $this->order->updated_at),
            'invoice' => $invoice,
            'lines' => $lines,
            'orders' => $this->reception
                ? $this->reception->invoiceableLines()->with('orderLine.order')->get()->map(fn (ReceptionLine $line) => $line->orderLine->order)->unique('id')
                : collect([$this->order]),
            'totals' => $invoice ? null : SupplierInvoice::totals(
                $this->supplier(),
                $lines,
                array_map(fn (string $cost): Money => Money::tryParse($cost) ?? Money::zero(), $this->unitCosts),
                Money::tryParse($this->freightFee) ?? Money::zero(),
                Money::tryParse($this->customsFee) ?? Money::zero(),
                $this->taxTotal(),
                Money::tryParse($this->invoiceTotal) ?? Money::zero(),
                Carbon::canBeCreatedFromFormat($this->invoiceDate, 'Y-m-d') ? Carbon::parse($this->invoiceDate) : null,
            ),
        ])->layout('layouts.app', ['title' => __('Facturation :number', ['number' => $document->number])]);
    }
}
