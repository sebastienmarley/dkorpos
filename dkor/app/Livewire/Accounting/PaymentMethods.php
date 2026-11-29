<?php

namespace App\Livewire\Accounting;

use App\Enums\LedgerAccountType;
use App\Models\CustomerPaymentMethod;
use App\Models\LedgerAccount;
use App\Models\MerchantPaymentMethod;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Modes de paiement des clients et du marchand, onglet des paramètres comptables (App\Livewire\Accounting\Settings).
 */
class PaymentMethods extends Component
{
    /** Types de compte qu'un mode marchand peut créditer : encaisse (actif) ou carte de crédit d'entreprise (passif). */
    private const MERCHANT_ACCOUNT_TYPES = [LedgerAccountType::Asset->value, LedgerAccountType::Liability->value];

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    /** Le livreur peut enregistrer ce mode à la livraison (ex. : TPV portatif). */
    public bool $isUsableOnDelivery = false;

    /** Compte d'encaisse ou de compensation des paiements reçus par ce mode (vide : Encaisse CAD). */
    public string $ledgerAccountId = '';

    public bool $showMerchantModal = false;

    public ?int $editingMerchantId = null;

    public string $merchantName = '';

    /** Compte crédité par les paiements aux fournisseurs faits avec ce mode (encaisse ou carte de crédit d'entreprise). */
    public string $merchantLedgerAccountId = '';

    public function openCreate(): void
    {
        $this->authorize('payment_methods.create');

        $this->reset(['editingId', 'name', 'isUsableOnDelivery', 'ledgerAccountId']);
        $this->resetValidation();
        $this->showModal = true;
    }

    public function openEdit(CustomerPaymentMethod $paymentMethod): void
    {
        $this->authorize('payment_methods.edit');
        abort_if($paymentMethod->isSystem(), 403);

        $this->editingId = $paymentMethod->id;
        $this->name = $paymentMethod->name;
        $this->isUsableOnDelivery = $paymentMethod->is_usable_on_delivery;
        $this->ledgerAccountId = (string) $paymentMethod->ledger_account_id;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function toggleActive(CustomerPaymentMethod $paymentMethod): void
    {
        $this->authorize('payment_methods.edit');
        abort_if($paymentMethod->isSystem(), 403);

        $paymentMethod->update(['is_active' => ! $paymentMethod->is_active]);

        Flux::toast(
            text: $paymentMethod->is_active ? __('Mode de paiement réactivé.') : __('Mode de paiement désactivé.'),
            variant: 'success',
        );
    }

    public function save(): void
    {
        $this->authorize($this->editingId ? 'payment_methods.edit' : 'payment_methods.create');

        $this->name = trim($this->name);

        $this->validate([
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('customer_payment_methods', 'name')->ignore($this->editingId),
                function (string $attribute, string $value, \Closure $fail): void {
                    $reserved = CustomerPaymentMethod::query()->whereNotNull('code')->whereKeyNot($this->editingId ?? 0)->pluck('name');

                    if ($reserved->contains(fn (string $name): bool => mb_strtolower($name) === mb_strtolower($value))) {
                        $fail(__('Ce nom est réservé à un mode de paiement géré par le système.'));
                    }
                },
            ],
            'ledgerAccountId' => ['nullable', 'integer', Rule::exists('ledger_accounts', 'id')->where('type', LedgerAccountType::Asset->value)],
        ]);

        $attributes = [
            'name' => $this->name,
            'is_usable_on_delivery' => $this->isUsableOnDelivery,
            'ledger_account_id' => filled($this->ledgerAccountId) ? (int) $this->ledgerAccountId : null,
        ];

        if ($this->editingId) {
            $paymentMethod = CustomerPaymentMethod::findOrFail($this->editingId);
            abort_if($paymentMethod->isSystem(), 403);
            $paymentMethod->update($attributes);
            Flux::toast(text: __('Mode de paiement mis à jour.'), variant: 'success');
        } else {
            CustomerPaymentMethod::create([...$attributes, 'is_active' => true]);
            Flux::toast(text: __('Mode de paiement créé.'), variant: 'success');
        }

        $this->showModal = false;
        $this->reset(['editingId', 'name', 'isUsableOnDelivery', 'ledgerAccountId']);
    }

    public function openCreateMerchant(): void
    {
        $this->authorize('payment_methods.create');

        $this->reset(['editingMerchantId', 'merchantName']);
        $this->merchantLedgerAccountId = (string) LedgerAccount::forKey(LedgerAccount::CASH_CAD)->id;
        $this->resetValidation();
        $this->showMerchantModal = true;
    }

    public function openEditMerchant(MerchantPaymentMethod $merchant): void
    {
        $this->authorize('payment_methods.edit');

        $this->editingMerchantId = $merchant->id;
        $this->merchantName = $merchant->name;
        $this->merchantLedgerAccountId = (string) $merchant->cashAccount()->id;
        $this->resetValidation();
        $this->showMerchantModal = true;
    }

    public function toggleMerchantActive(MerchantPaymentMethod $merchant): void
    {
        $this->authorize('payment_methods.edit');

        $merchant->update(['is_active' => ! $merchant->is_active]);

        Flux::toast(
            text: $merchant->is_active ? __('Méthode marchande réactivée.') : __('Méthode marchande désactivée.'),
            variant: 'success',
        );
    }

    public function saveMerchant(): void
    {
        $this->authorize($this->editingMerchantId ? 'payment_methods.edit' : 'payment_methods.create');

        $this->merchantName = trim($this->merchantName);

        $this->validate([
            'merchantName' => ['required', 'string', 'max:255', Rule::unique('merchant_payment_methods', 'name')->ignore($this->editingMerchantId)],
            'merchantLedgerAccountId' => ['required', 'integer', Rule::exists('ledger_accounts', 'id')->whereIn('type', self::MERCHANT_ACCOUNT_TYPES)],
        ]);

        $attributes = ['name' => $this->merchantName, 'ledger_account_id' => (int) $this->merchantLedgerAccountId];

        if ($this->editingMerchantId) {
            MerchantPaymentMethod::findOrFail($this->editingMerchantId)->update($attributes);
            Flux::toast(text: __('Méthode marchande mise à jour.'), variant: 'success');
        } else {
            MerchantPaymentMethod::create([...$attributes, 'is_active' => true]);
            Flux::toast(text: __('Méthode marchande créée.'), variant: 'success');
        }

        $this->showMerchantModal = false;
        $this->reset(['editingMerchantId', 'merchantName', 'merchantLedgerAccountId']);
    }

    public function render(): View
    {
        return view('livewire.accounting.payment-methods', [
            'paymentMethods' => CustomerPaymentMethod::query()->with('ledgerAccount')->orderByDesc('is_active')->orderBy('name')->get(),
            'cashAccounts' => LedgerAccount::query()->where('type', LedgerAccountType::Asset)->orderBy('code')->get(),
            'merchantMethods' => MerchantPaymentMethod::query()->with('ledgerAccount')->orderByDesc('is_active')->orderBy('name')->get(),
            'merchantAccounts' => $this->showMerchantModal ? LedgerAccount::query()->whereIn('type', self::MERCHANT_ACCOUNT_TYPES)->orderBy('code')->get() : collect(),
        ]);
    }
}
