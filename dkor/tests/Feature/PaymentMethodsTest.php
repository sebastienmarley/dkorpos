<?php

use App\Enums\LedgerAccountType;
use App\Livewire\Accounting\PaymentMethods;
use App\Models\CustomerPaymentMethod;
use App\Models\LedgerAccount;
use App\Models\MerchantPaymentMethod;
use App\Models\Role;
use App\Models\User;
use App\Support\Money;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->withRole('admin')->create());
});

it('crée un mode de paiement', function () {
    Livewire::test(PaymentMethods::class)
        ->call('openCreate')
        ->set('name', '  Visa ')
        ->call('save')
        ->assertHasNoErrors();

    expect(CustomerPaymentMethod::where('name', 'Visa')->sole())->is_active->toBeTrue()->code->toBeNull();
});

it('associe un mode de paiement à un compte d\'actif du grand livre', function () {
    $clearing = LedgerAccount::factory()->create(['code' => '1030', 'name' => 'Compensation Visa', 'type' => LedgerAccountType::Asset]);

    Livewire::test(PaymentMethods::class)
        ->call('openCreate')
        ->set('name', 'Visa')
        ->set('ledgerAccountId', (string) LedgerAccount::forKey(LedgerAccount::MERCHANDISE_SALES)->id)
        ->call('save')
        ->assertHasErrors('ledgerAccountId')
        ->set('ledgerAccountId', (string) $clearing->id)
        ->call('save')
        ->assertHasNoErrors();

    expect(CustomerPaymentMethod::where('name', 'Visa')->sole()->cashAccount()->is($clearing))->toBeTrue()
        ->and(CustomerPaymentMethod::cash()->cashAccount()->system_key)->toBe(LedgerAccount::CASH_CAD);
});

it('refuse un nom en double', function () {
    CustomerPaymentMethod::factory()->create(['name' => 'Débit']);

    Livewire::test(PaymentMethods::class)
        ->call('openCreate')
        ->set('name', 'Débit')
        ->call('save')
        ->assertHasErrors('name');
});

it('renomme, désactive et réactive un mode de paiement', function () {
    $method = CustomerPaymentMethod::factory()->create(['name' => 'Cheque']);

    Livewire::test(PaymentMethods::class)
        ->call('openEdit', $method->id)
        ->set('name', 'Chèque')
        ->call('save')
        ->call('toggleActive', $method->id);

    expect($method->fresh())->name->toBe('Chèque')->is_active->toBeFalse();

    Livewire::test(PaymentMethods::class)->call('toggleActive', $method->id);

    expect($method->fresh()->is_active)->toBeTrue();
});

it('refuse l\'accès sans permission', function () {
    Role::create(['name' => 'visiteur', 'label' => 'Visiteur', 'level' => 0, 'guard_name' => 'web']);
    $this->actingAs(User::factory()->withRole('visiteur')->create());

    $this->get(route('accounting.settings', ['tab' => 'payment-methods']))->assertForbidden();

    Livewire::test(PaymentMethods::class)->call('openCreate')->assertForbidden();
});

it('crée le mode Comptant géré par le système', function () {
    expect(CustomerPaymentMethod::where('code', CustomerPaymentMethod::CASH)->sole())
        ->name->toBe('Comptant')
        ->is_active->toBeTrue();
});

it('ne permet pas de modifier ni de désactiver le mode Comptant', function () {
    $cash = CustomerPaymentMethod::cash();

    Livewire::test(PaymentMethods::class)
        ->assertSee('Géré par le système')
        ->assertDontSeeHtml('wire:click="openEdit('.$cash->id.')"')
        ->call('openEdit', $cash->id)
        ->assertForbidden();

    Livewire::test(PaymentMethods::class)->call('toggleActive', $cash->id)->assertForbidden();

    expect($cash->fresh())->name->toBe('Comptant')->is_active->toBeTrue();
});

it('refuse de créer un autre mode portant le nom réservé', function () {
    Livewire::test(PaymentMethods::class)
        ->call('openCreate')
        ->set('name', 'COMPTANT')
        ->call('save')
        ->assertHasErrors('name');
});

it('arrondit le comptant au 5 sous près', function () {
    expect(CustomerPaymentMethod::roundCash(Money::of(11498)))->toBeMoney(11500)
        ->and(CustomerPaymentMethod::roundCash(Money::of(11497)))->toBeMoney(11495);
});

it('gère les méthodes marchandes et leur compte au grand livre', function () {
    $card = LedgerAccount::factory()->create(['code' => '2150', 'name' => 'Carte Visa entreprise', 'type' => LedgerAccountType::Liability]);

    Livewire::test(PaymentMethods::class)
        ->call('openCreateMerchant')
        ->assertSet('merchantLedgerAccountId', (string) LedgerAccount::forKey(LedgerAccount::CASH_CAD)->id)
        ->set('merchantName', ' Amex ')
        ->call('saveMerchant')
        ->assertHasNoErrors();

    $merchant = MerchantPaymentMethod::where('name', 'Amex')->sole();
    expect($merchant)->is_active->toBeTrue()->ledger_account_id->toBe(LedgerAccount::forKey(LedgerAccount::CASH_CAD)->id);

    Livewire::test(PaymentMethods::class)
        ->call('openEditMerchant', $merchant->id)
        ->set('merchantName', 'Visa entreprise')
        ->set('merchantLedgerAccountId', (string) $card->id)
        ->call('saveMerchant')
        ->call('toggleMerchantActive', $merchant->id)
        ->assertSee('2150 — Carte Visa entreprise');

    expect($merchant->fresh())->name->toBe('Visa entreprise')->ledger_account_id->toBe($card->id)->is_active->toBeFalse();
});

it('refuse une méthode marchande sans compte ou reliée à un compte de produit ou de charge', function (?string $accountKey) {
    Livewire::test(PaymentMethods::class)
        ->call('openCreateMerchant')
        ->set('merchantName', 'Amex')
        ->set('merchantLedgerAccountId', $accountKey ? (string) LedgerAccount::forKey($accountKey)->id : '')
        ->call('saveMerchant')
        ->assertHasErrors('merchantLedgerAccountId');

    expect(MerchantPaymentMethod::where('name', 'Amex')->exists())->toBeFalse();
})->with([
    'sans compte' => [null],
    'charge' => [LedgerAccount::STORE_SUPPLIES],
    'produit' => [LedgerAccount::MERCHANDISE_SALES],
]);

it('crée les modes marchands de référence sans doubler ni modifier ceux qui existent', function () {
    $references = MerchantPaymentMethod::whereNotNull('code')->pluck('ledger_account_id', 'code');

    expect($references->keys()->sort()->values()->all())->toBe(['card', 'cheque', 'cheque_usd', 'debit', 'transfer'])
        ->and($references['cheque_usd'])->toBe(LedgerAccount::forKey(LedgerAccount::CASH_USD)->id)
        ->and($references['cheque'])->toBe(LedgerAccount::forKey(LedgerAccount::CASH_CAD)->id);

    MerchantPaymentMethod::where('code', 'transfer')->update(['code' => null, 'name' => 'virement']);
    MerchantPaymentMethod::where('code', 'cheque')->update(['name' => 'Chèque CAD']);

    MerchantPaymentMethod::ensureReferenceMethods();

    expect(MerchantPaymentMethod::count())->toBe(5)
        ->and(MerchantPaymentMethod::where('code', 'transfer')->value('name'))->toBe('virement')
        ->and(MerchantPaymentMethod::where('code', 'cheque')->value('name'))->toBe('Chèque CAD');
});

it('refuse un nom de méthode marchande en double', function () {
    Livewire::test(PaymentMethods::class)
        ->call('openCreateMerchant')
        ->set('merchantName', 'Chèque')
        ->call('saveMerchant')
        ->assertHasErrors('merchantName');
});
