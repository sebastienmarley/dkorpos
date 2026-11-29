<div class="sm:p-6">
    <div class="mb-6 flex items-center gap-2">
        <flux:heading level="1" size="xl">{{ __('Paramètres comptables') }}</flux:heading>
        <flux:tooltip :content="__('Modes de paiement des clients et du marchand, taxes et devises')">
            <flux:icon name="information-circle" variant="mini" class="text-zinc-400" />
        </flux:tooltip>
    </div>

    {{-- Onglets --}}
    <div x-data="{ tab: @entangle('tab') }">
        <x-tabs class="mb-6" :save-on-switch="false" :tabs="array_filter([
            'payment-methods' => $this->canViewPaymentMethods() ? __('Modes de paiement') : null,
            'taxes' => $this->canViewTaxes() ? __('Taxes') : null,
            'currencies' => $this->canViewCurrencies() ? __('Devises') : null,
        ])" />

        @if ($this->canViewPaymentMethods())
            <div x-show="tab === 'payment-methods'" x-cloak>
                <livewire:accounting.payment-methods />
            </div>
        @endif

        @if ($this->canViewTaxes())
            <div x-show="tab === 'taxes'" x-cloak>
                <livewire:accounting.taxes />
            </div>
        @endif

        @if ($this->canViewCurrencies())
            <div x-show="tab === 'currencies'" x-cloak>
                <livewire:accounting.currencies />
            </div>
        @endif
    </div>
</div>
