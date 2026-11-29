<?php

namespace App\Livewire\Accounting;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Paramètres comptables (#173) : modes de paiement, taxes et devises, en onglets, chacun selon sa permission.
 */
class Settings extends Component
{
    #[Url]
    public string $tab = '';

    public function mount(): void
    {
        abort_unless($this->availableTabs() !== [], 403);

        if (! in_array($this->tab, $this->availableTabs(), true)) {
            $this->tab = $this->availableTabs()[0];
        }
    }

    public function canViewPaymentMethods(): bool
    {
        return auth()->user()->can('payment_methods.view');
    }

    public function canViewTaxes(): bool
    {
        return auth()->user()->can('taxes.view');
    }

    public function canViewCurrencies(): bool
    {
        return auth()->user()->can('currencies.view');
    }

    /** @return list<string> */
    private function availableTabs(): array
    {
        return array_keys(array_filter([
            'payment-methods' => $this->canViewPaymentMethods(),
            'taxes' => $this->canViewTaxes(),
            'currencies' => $this->canViewCurrencies(),
        ]));
    }

    public function render(): View
    {
        return view('livewire.accounting.settings')
            ->layout('layouts.app', ['title' => __('Paramètres comptables')]);
    }
}
