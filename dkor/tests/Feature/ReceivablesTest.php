<?php

use App\Enums\LedgerAccountType;
use App\Livewire\Accounting\Collections;
use App\Livewire\Accounting\Receivables;
use App\Models\CustomerOrder;
use App\Models\CustomerPaymentMethod;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\LedgerEntryLine;
use App\Models\Service;
use App\Models\Store;
use App\Models\User;
use App\Support\Money;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->withRole('admin')->create());
});

/**
 * Solde d'un compte en cents, débits moins crédits.
 */
function receivablesAccountBalance(string $key): int
{
    return LedgerEntryLine::where('ledger_account_id', LedgerAccount::forKey($key)->id)->get()
        ->sum(fn (LedgerEntryLine $line): int => $line->debit->cents() - $line->credit->cents());
}

/**
 * Commande avec un service complété non payé : 91,98 $ aux comptes clients.
 */
function orderWithReceivable(?Store $store = null): CustomerOrder
{
    $order = CustomerOrder::factory()->create($store ? ['store_id' => $store->id] : []);
    $order->completeServiceLine($order->addService(Service::factory()->internal(Money::parse(80))->create(), null, 1, 'Livraison'));

    return $order->fresh();
}

/**
 * Commande avec un article non ramassé payé d'avance : le paiement va aux dépôts de clients.
 */
function orderWithDeposit(int $cents, ?CustomerPaymentMethod $method = null): CustomerOrder
{
    $order = CustomerOrder::factory()->create();
    stockedLine($order, 1, 1, 100);
    $order->pickUp([], [['method_id' => ($method ?? CustomerPaymentMethod::cash())->id, 'amount' => Money::of($cents)]]);

    return $order->fresh();
}

it('donne par client le dû et les dépôts, avec des totaux égaux aux soldes du grand livre', function () {
    $receivable = orderWithReceivable();
    $deposit = orderWithDeposit(5000);
    LedgerEntry::post('Écriture manuelle', [
        ['account' => LedgerAccount::forKey(LedgerAccount::ACCOUNTS_RECEIVABLE), 'debit' => Money::of(100)],
        ['account' => LedgerAccount::forKey(LedgerAccount::CASH_CAD), 'credit' => Money::of(100)],
    ]);

    Livewire::test(Receivables::class)
        ->assertViewHas('customers', function ($customers) use ($receivable, $deposit): bool {
            $rows = collect($customers->items())->keyBy('customer_id');

            return $rows->count() === 2
                && $rows[$receivable->customer_id]['balances']['receivable']->cents() === 9198
                && $rows[$receivable->customer_id]['balances']['net']->cents() === 9198
                && $rows[$deposit->customer_id]['balances']['deposits']->cents() === 5000
                && $rows[$deposit->customer_id]['balances']['net']->cents() === -5000;
        })
        ->assertViewHas('totals', fn (array $totals): bool => $totals['total']['receivable']->cents() === receivablesAccountBalance(LedgerAccount::ACCOUNTS_RECEIVABLE)
            && $totals['total']['deposits']->cents() === -receivablesAccountBalance(LedgerAccount::CUSTOMER_DEPOSITS)
            && $totals['unassigned']['receivable']->cents() === 100);
});

it('ouvre le détail d\'un client avec ses commandes qui ont un dû ou un dépôt', function () {
    $order = orderWithReceivable();

    Livewire::test(Receivables::class)
        ->call('openCustomer', $order->customer_id)
        ->assertSet('showCustomer', true)
        ->assertViewHas('detailOrders', fn ($orders): bool => $orders->count() === 1
            && $orders->first()['order']->is($order)
            && $orders->first()['balances']['receivable']->cents() === 9198)
        ->assertSee(route('customer-orders.show', $order));
});

it('filtre par nom de client et exporte en CSV', function () {
    $order = orderWithReceivable();
    orderWithDeposit(5000);

    Livewire::test(Receivables::class)
        ->set('search', $order->customer->lastname)
        ->assertViewHas('customers', fn ($customers): bool => $customers->total() === 1)
        ->call('export')
        ->assertFileDownloaded('comptes-clients_'.today()->toDateString().'.csv');
});

it('limite un usager sans stores.all au magasin de sa fiche, quel que soit le filtre', function () {
    $other = Store::factory()->create();
    orderWithReceivable();
    orderWithReceivable($other);

    $manager = User::factory()->withRole('manager')->create();
    $this->actingAs($manager);

    expect($manager->hasAllStores())->toBeFalse();

    Livewire::test(Receivables::class)
        ->set('storeFilter', (string) $other->id)
        ->assertViewHas('stores', fn ($stores): bool => $stores->isEmpty())
        ->assertViewHas('totals', fn (array $totals): bool => $totals['total']['receivable']->cents() === 9198)
        ->assertViewHas('customers', fn ($customers): bool => $customers->total() === 1);
});

it('ne charge les encaissements qu\'une fois la période choisie', function () {
    orderWithDeposit(5000);

    Livewire::test(Collections::class)
        ->assertViewHas('totals', null)
        ->assertSee(__('Choisissez une période pour voir les encaissements.'))
        ->set('from', today()->toDateString())
        ->assertViewHas('totals', null)
        ->set('to', today()->toDateString())
        ->assertViewHas('totals', fn (?array $totals): bool => $totals !== null);
});

it('donne les encaissements par jour et par mode, au net du mouvement du compte du mode', function () {
    $clearing = LedgerAccount::factory()->create(['code' => '1030', 'name' => 'Compensation Visa', 'type' => LedgerAccountType::Asset]);
    $visa = CustomerPaymentMethod::factory()->create(['name' => 'Visa', 'ledger_account_id' => $clearing->id]);

    $this->travelTo('2026-11-10 14:00');
    orderWithDeposit(4001);
    orderWithDeposit(5000, $visa);
    $this->travelTo('2026-11-11 10:00');
    orderWithDeposit(6000, $visa);

    $clearingBalance = LedgerEntryLine::where('ledger_account_id', $clearing->id)->get()
        ->sum(fn (LedgerEntryLine $line): int => $line->debit->cents() - $line->credit->cents());

    Livewire::test(Collections::class)
        ->set('from', '2026-11-01')
        ->set('to', '2026-11-30')
        ->assertViewHas('rows', function ($rows) use ($visa, $clearingBalance): bool {
            $visaRows = $rows->filter(fn (array $row): bool => $row['method']->is($visa));
            $cash = $rows->first(fn (array $row): bool => $row['method']->isCash());

            return $rows->count() === 3
                && $rows->first()['date']->toDateString() === '2026-11-11'
                && $visaRows->sum(fn (array $row): int => $row['net']->cents()) === $clearingBalance
                && $cash['net']->cents() === receivablesAccountBalance(LedgerAccount::CASH_CAD)
                && $cash['net']->cents() === $cash['payments']->plus($cash['rounding'])->cents();
        })
        ->assertViewHas('totals', fn (array $totals): bool => $totals['payments']->cents() === 15001)
        ->call('export')
        ->assertFileDownloaded('encaissements_2026-11-01_2026-11-30.csv');
});

it('donne aux gérants et à la comptable l\'accès aux comptes clients et aux encaissements', function (string $role, bool $allowed) {
    expect(User::factory()->withRole($role)->create()->can('receivables.view'))->toBe($allowed);
})->with([
    'gérant' => ['manager', true],
    'comptable' => ['accounting', true],
    'vendeur' => ['salesman', false],
]);
