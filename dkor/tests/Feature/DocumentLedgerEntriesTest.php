<?php

use App\Actions\CancelSupplierPayment;
use App\Actions\RecordSupplierPayment;
use App\Enums\SupplierType;
use App\Livewire\Accounting\DocumentEntries;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderPayment;
use App\Models\CustomerPaymentMethod;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\MerchantPaymentMethod;
use App\Models\Product;
use App\Models\Reception;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Support\Money;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->withRole('admin')->create());
});

/**
 * Descriptions des écritures que l'encadré charge une fois ouvert.
 *
 * @return list<string>
 */
function openedEntryDescriptions(SupplierInvoice|CustomerOrder|Reception $document): array
{
    $component = Livewire::test(DocumentEntries::class, ['document' => $document])
        ->assertViewHas('entries', fn ($entries): bool => $entries->isEmpty())
        ->call('toggle')
        ->assertSet('open', true);

    return $component->viewData('entries')->pluck('description')->all();
}

it('montre dans la fiche d\'une facture son écriture, et celles des paiements qui la règlent et de leur annulation', function () {
    $supplier = Supplier::factory()->create(['name' => 'Fournitures Sud', 'type' => SupplierType::Service]);
    $invoice = SupplierInvoice::recordStandalone($supplier, [
        'invoice_number' => 'F-77',
        'invoice_date' => today()->toDateString(),
        'merchandise_total' => '40',
        'invoice_total' => '40',
        'ledger_account_id' => LedgerAccount::forKey(LedgerAccount::STORE_SUPPLIES)->id,
    ]);
    $other = SupplierInvoice::recordStandalone($supplier, [
        'invoice_number' => 'F-78',
        'invoice_date' => today()->toDateString(),
        'merchandise_total' => '10',
        'invoice_total' => '10',
        'ledger_account_id' => LedgerAccount::forKey(LedgerAccount::STORE_SUPPLIES)->id,
    ]);
    $payment = app(RecordSupplierPayment::class)->handle(auth()->user(), $supplier, MerchantPaymentMethod::where('code', 'cheque')->sole(), today(), '501', [$invoice->id => ['amount' => Money::parse(40)]], Money::zero());
    app(CancelSupplierPayment::class)->handle(auth()->user(), $payment, 'Chèque perdu');

    expect(openedEntryDescriptions($invoice))->toBe([
        'Facture F-77 — Fournitures Sud',
        'Paiement 501 — Fournitures Sud',
        'Annulation — Paiement 501 — Fournitures Sud',
    ]);

    $supplies = LedgerAccount::forKey(LedgerAccount::STORE_SUPPLIES);

    Livewire::test(DocumentEntries::class, ['document' => $invoice])
        ->call('toggle')
        ->assertSee($supplies->code.' — '.$supplies->name)
        ->assertSee(Money::parse(40)->format());

    $this->get(route('accounting.invoices.show', $invoice))->assertOk()->assertSeeLivewire(DocumentEntries::class);
    expect(openedEntryDescriptions($other))->toBe(['Facture F-78 — Fournitures Sud']);
});

it('montre dans la fiche d\'une réception son écriture et celle de son renversement', function () {
    $supplier = Supplier::factory()->create(['type' => SupplierType::Product]);
    $receptionLine = receiveProduct(Product::factory()->create(['supplier_id' => $supplier->id]), 3, 10.0);
    $reception = $receptionLine->reception;
    $receptionLine->reverse(1, 'Abîmé', auth()->id());

    $descriptions = openedEntryDescriptions($reception->fresh());

    expect($descriptions)->toHaveCount(2)
        ->and($descriptions[0])->toStartWith('Réception ')
        ->and($descriptions[1])->toStartWith('Renversement de la réception ');

    $this->get(route('receptions.show', $reception))->assertOk()->assertSeeLivewire(DocumentEntries::class);

    $invoice = SupplierInvoice::record($reception->fresh(), ['invoice_number' => 'R-1', 'invoice_date' => today()->toDateString(), 'invoice_total' => '20']);

    $this->get(route('accounting.invoices.reception', $reception))->assertOk()->assertSeeLivewire(DocumentEntries::class);
    expect(openedEntryDescriptions($invoice))->toHaveCount(1);
});

it('montre dans la fiche d\'une commande client ses écritures de paiement et de ventes', function () {
    $order = CustomerOrder::factory()->create();
    pickedUpLine($order, 1, 100, CustomerPaymentMethod::cash());

    $entries = LedgerEntry::query()->whereMorphedTo('reference', $order)->get()
        ->merge(LedgerEntry::query()->whereHasMorph('reference', [CustomerOrderPayment::class], fn ($query) => $query->where('customer_order_id', $order->id))->get());

    expect(openedEntryDescriptions($order->fresh()))->toHaveCount(2)
        ->toEqualCanonicalizing($entries->pluck('description')->all());

    $this->get(route('customer-orders.show', $order))->assertOk()->assertSeeLivewire(DocumentEntries::class);
});

it('indique qu\'un document n\'a pas d\'écriture au lieu d\'un encadré vide', function () {
    $invoice = SupplierInvoice::factory()->create();

    Livewire::test(DocumentEntries::class, ['document' => $invoice])
        ->assertDontSee('Aucune écriture au grand livre pour ce document')
        ->call('toggle')
        ->assertSee('Aucune écriture au grand livre pour ce document');
});

it('cache l\'encadré sans ledger.view et refuse d\'en charger les écritures', function () {
    Role::create(['name' => 'visiteur', 'label' => 'Visiteur', 'level' => 0, 'guard_name' => 'web']);
    $user = User::factory()->withRole('visiteur')->create();
    $user->givePermissionTo(['customer_orders.view']);
    $this->actingAs($user);

    $order = CustomerOrder::factory()->create();

    $this->get(route('customer-orders.show', $order))->assertOk()->assertDontSeeLivewire(DocumentEntries::class);

    Livewire::test(DocumentEntries::class, ['document' => $order])->assertForbidden();
});
