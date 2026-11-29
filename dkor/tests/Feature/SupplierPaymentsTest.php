<?php

use App\Actions\CancelSupplierPayment;
use App\Actions\RecordSupplierPayment;
use App\Enums\LedgerAccountType;
use App\Enums\SupplierType;
use App\Livewire\Accounting\Payables;
use App\Models\Currency;
use App\Models\LedgerAccount;
use App\Models\LedgerEntryLine;
use App\Models\MerchantPaymentMethod;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->withRole('accounting')->create());
});

function payablesBalance(string $key): int
{
    return LedgerEntryLine::where('ledger_account_id', LedgerAccount::forKey($key)->id)->get()
        ->sum(fn (LedgerEntryLine $line): int => $line->debit->cents() - $line->credit->cents());
}

function invoiceFor(Supplier $supplier, string $number, string $total, ?string $date = null): SupplierInvoice
{
    return SupplierInvoice::recordStandalone($supplier, [
        'invoice_number' => $number,
        'invoice_date' => $date ?? today()->toDateString(),
        'merchandise_total' => $total,
        'invoice_total' => $total,
        'ledger_account_id' => LedgerAccount::forKey(LedgerAccount::STORE_SUPPLIES)->id,
    ]);
}

/**
 * @param  array<int, array{amount: Money, discount?: bool}>  $allocations
 */
function pay(Supplier $supplier, array $allocations, ?Money $amountCad = null, ?string $paidOn = null, string $method = 'cheque'): SupplierPayment
{
    return app(RecordSupplierPayment::class)->handle(
        auth()->user(),
        $supplier,
        MerchantPaymentMethod::where('code', $method)->sole(),
        Carbon::parse($paidOn ?? today()->toDateString()),
        '1001',
        $allocations,
        $amountCad ?? Money::zero(),
    );
}

it('liste les factures dues par fournisseur et signale les escomptes qui arrivent à échéance', function () {
    $supplier = Supplier::factory()->create(['name' => 'Meubles Nord', 'type' => SupplierType::Product, 'early_payment_discount_percent' => 2, 'early_payment_discount_days' => 5]);
    $due = invoiceFor($supplier, 'F-DUE', '100');
    $paid = invoiceFor($supplier, 'F-PAID', '50');
    pay($supplier, [$paid->id => ['amount' => Money::parse(49), 'discount' => true]]);

    $this->get(route('accounting.payables'))->assertOk();

    Livewire::test(Payables::class)
        ->assertSee('Meubles Nord')
        ->assertViewHas('invoicesBySupplier', fn ($groups): bool => $groups->flatten()->pluck('invoice_number')->all() === ['F-DUE'])
        ->assertSee(__(':amount d\'ici le :date', ['amount' => Money::parse(2)->format(), 'date' => $due->discount_due_date->format('Y-m-d')]))
        ->assertViewHas('totalCad', fn (Money $total): bool => $total->cents() === 10000 && $total->cents() === -payablesBalance(LedgerAccount::ACCOUNTS_PAYABLE));
});

it('exporte les factures ouvertes par fournisseur avec l\'échéance de l\'escompte et le solde en devise et en CAD', function () {
    $this->travelTo('2026-10-20');
    $cad = Supplier::factory()->create(['name' => 'Meubles Nord', 'type' => SupplierType::Product, 'early_payment_discount_percent' => 2, 'early_payment_discount_days' => 5]);
    $usd = Supplier::factory()->create(['name' => 'Acme', 'type' => SupplierType::Product, 'currency_id' => Currency::factory()->create(['code' => 'USD', 'rate' => 1.35])->id]);
    invoiceFor($cad, 'F-1', '100');
    invoiceFor($usd, 'F-USD', '10.01');
    pay($cad, [invoiceFor($cad, 'F-PAID', '50')->id => ['amount' => Money::parse(50)]]);

    $header = "\u{FEFF}Fournisseur;Facture;Date;\"Escompte d'ici le\";Escompte;Devise;\"Montant net\";\"Solde dû\";Taux;\"Solde dû (CAD)\"\n";

    Livewire::test(Payables::class)
        ->call('export')
        ->assertFileDownloaded('comptes-a-payer_2026-10-20.csv', $header
            ."Acme;F-USD;2026-10-20;;;USD;10,01;10,01;1,350000;13,51\n"
            ."\"Meubles Nord\";F-1;2026-10-20;2026-10-25;2,00;CAD;100,00;100,00;1,000000;100,00\n")
        ->set('supplierFilter', (string) $usd->id)
        ->call('export')
        ->assertFileDownloaded('comptes-a-payer_2026-10-20.csv', $header."Acme;F-USD;2026-10-20;;;USD;10,01;10,01;1,350000;13,51\n");
});

it('mène chaque facture due à sa fiche, seulement avec invoices.view', function () {
    $supplier = Supplier::factory()->create(['type' => SupplierType::Product]);
    $invoice = invoiceFor($supplier, 'F-1', '100');
    $invoiceUrl = route('accounting.invoices.show', $invoice);

    Livewire::test(Payables::class)->assertSeeHtml('data-href="'.$invoiceUrl.'"');

    $payer = User::factory()->withRole('salesman')->create();
    $payer->givePermissionTo('supplier_payments.view');

    Livewire::actingAs($payer)->test(Payables::class)
        ->assertSee('F-1')
        ->assertDontSeeHtml($invoiceUrl);
});

it('répartit un paiement sur plusieurs factures et passe son écriture', function () {
    $supplier = Supplier::factory()->create(['type' => SupplierType::Product]);
    $first = invoiceFor($supplier, 'F-1', '100');
    $second = invoiceFor($supplier, 'F-2', '60');

    Livewire::test(Payables::class)
        ->call('openPayment', $supplier->id)
        ->call('payInFull', $first->id)
        ->assertSet("amounts.{$first->id}", '100.00')
        ->set("amounts.{$second->id}", '20')
        ->set('reference', 'CHQ-55')
        ->call('savePayment')
        ->assertHasNoErrors();

    $payment = SupplierPayment::sole();

    expect($payment)->amount->toBeMoney(12000)->amount_cad->toBeMoney(12000)->reference->toBe('CHQ-55')
        ->and($first->fresh()->isPaid())->toBeTrue()
        ->and($second->fresh()->balanceDue())->toBeMoney(4000)
        ->and(payablesBalance(LedgerAccount::ACCOUNTS_PAYABLE))->toBe(-4000)
        ->and(payablesBalance(LedgerAccount::CASH_CAD))->toBe(-12000);

    $this->get(route('accounting.invoices.show', $first))->assertSee('Payée')->assertSee('CHQ-55');
});

it('crédite le compte du mode choisi et le fige sur le paiement', function () {
    $supplier = Supplier::factory()->create(['type' => SupplierType::Product]);
    $invoice = invoiceFor($supplier, 'F-1', '100');
    $card = LedgerAccount::factory()->create(['code' => '2150', 'name' => 'Carte Visa entreprise', 'type' => LedgerAccountType::Liability]);
    $method = MerchantPaymentMethod::factory()->create(['name' => 'Visa entreprise', 'ledger_account_id' => $card->id]);

    Livewire::test(Payables::class)
        ->call('openPayment', $supplier->id)
        ->assertSet('methodId', (string) MerchantPaymentMethod::where('code', 'cheque')->value('id'))
        ->set('methodId', (string) $method->id)
        ->call('payInFull', $invoice->id)
        ->call('savePayment')
        ->assertHasNoErrors();

    $method->update(['ledger_account_id' => LedgerAccount::forKey(LedgerAccount::CASH_CAD)->id]);

    expect(SupplierPayment::sole())->merchant_payment_method_id->toBe($method->id)->ledger_account_id->toBe($card->id)
        ->and(payablesBalance(LedgerAccount::ACCOUNTS_PAYABLE))->toBe(0)
        ->and(LedgerEntryLine::where('ledger_account_id', $card->id)->sum('credit'))->toBe(10000);

    Livewire::test(Payables::class)->assertSee('Visa entreprise');
});

it('propose le chèque USD à un fournisseur en devise et le refuse à un fournisseur en CAD', function () {
    $usd = Supplier::factory()->create(['type' => SupplierType::Product, 'currency_id' => Currency::factory()->create(['code' => 'USD', 'rate' => 1.35])->id]);
    $cad = Supplier::factory()->create(['type' => SupplierType::Product]);
    $chequeUsd = MerchantPaymentMethod::where('code', 'cheque_usd')->sole();
    invoiceFor($usd, 'F-USD', '10');
    $cadInvoice = invoiceFor($cad, 'F-CAD', '10');

    Livewire::test(Payables::class)
        ->call('openPayment', $usd->id)
        ->assertSet('methodId', (string) $chequeUsd->id)
        ->call('openPayment', $cad->id)
        ->assertViewHas('methods', fn ($methods): bool => ! $methods->contains('id', $chequeUsd->id))
        ->set('methodId', (string) $chequeUsd->id)
        ->call('payInFull', $cadInvoice->id)
        ->call('savePayment')
        ->assertHasErrors('methodId');

    expect(fn () => pay($cad, [$cadInvoice->id => ['amount' => Money::parse(10)]], method: 'cheque_usd'))->toThrow(DomainException::class, 'encaisse USD')
        ->and(SupplierPayment::count())->toBe(0);
});

it('refuse un mode désactivé pour un nouveau paiement mais garde les paiements qui l\'utilisent', function () {
    $supplier = Supplier::factory()->create(['type' => SupplierType::Product]);
    $invoice = invoiceFor($supplier, 'F-1', '100');
    $payment = pay($supplier, [$invoice->id => ['amount' => Money::parse(40)]], method: 'transfer');
    MerchantPaymentMethod::where('code', 'transfer')->update(['is_active' => false]);

    expect(fn () => pay($supplier, [$invoice->id => ['amount' => Money::parse(10)]], method: 'transfer'))->toThrow(DomainException::class, 'désactivé');

    Livewire::test(Payables::class)
        ->assertSee('Virement')
        ->call('openPayment', $supplier->id)
        ->assertViewHas('methods', fn ($methods): bool => ! $methods->contains('code', 'transfer'))
        ->call('openCancel', $payment->id)
        ->set('cancellationReason', 'Erreur')
        ->call('cancelPayment')
        ->assertHasNoErrors();

    expect($payment->fresh()->isCancelled())->toBeTrue();
});

it('refuse un montant qui dépasse le solde dû ou une facture d\'un autre fournisseur', function () {
    $supplier = Supplier::factory()->create(['type' => SupplierType::Product]);
    $invoice = invoiceFor($supplier, 'F-1', '100');
    $other = invoiceFor(Supplier::factory()->create(), 'F-X', '10');

    Livewire::test(Payables::class)
        ->call('openPayment', $supplier->id)
        ->set("amounts.{$invoice->id}", '100.01')
        ->call('savePayment')
        ->assertHasErrors('amounts');

    expect(fn () => pay($supplier, [$other->id => ['amount' => Money::parse(10)]]))->toThrow(DomainException::class)
        ->and(fn () => pay($supplier, [$invoice->id => ['amount' => Money::zero()]]))->toThrow(DomainException::class)
        ->and(SupplierPayment::count())->toBe(0);
});

it('applique l\'escompte de paiement rapide avant son échéance seulement, au paiement qui solde la facture', function () {
    $supplier = Supplier::factory()->create(['type' => SupplierType::Product, 'early_payment_discount_percent' => 2, 'early_payment_discount_days' => 10]);
    $invoice = invoiceFor($supplier, 'F-1', '100', '2026-10-01');

    expect(fn () => pay($supplier, [$invoice->id => ['amount' => Money::parse(98), 'discount' => true]], paidOn: '2026-10-12'))->toThrow(DomainException::class, 'ne s\'applique plus')
        ->and(fn () => pay($supplier, [$invoice->id => ['amount' => Money::parse(50), 'discount' => true]], paidOn: '2026-10-05'))->toThrow(DomainException::class, 'qui la solde');

    pay($supplier, [$invoice->id => ['amount' => Money::parse(98), 'discount' => true]], paidOn: '2026-10-11');

    expect($invoice->fresh()->isPaid())->toBeTrue()
        ->and(payablesBalance(LedgerAccount::ACCOUNTS_PAYABLE))->toBe(0)
        ->and(payablesBalance(LedgerAccount::PURCHASE_DISCOUNTS))->toBe(-200)
        ->and(payablesBalance(LedgerAccount::CASH_CAD))->toBe(-9800);
});

it('propose le montant net sans les manquants pour une facture avec une demande de crédit', function () {
    $supplier = Supplier::factory()->create(['type' => SupplierType::Product]);
    $invoice = invoiceFor($supplier, 'F-1', '100');
    $invoice->update(['credit_requested' => Money::parse(30)]);

    expect($invoice->fresh()->balanceDue())->toBeMoney(7000);
});

it('porte l\'écart de change d\'une facture en USD au gain ou perte de change et solde au cent près', function () {
    $supplier = Supplier::factory()->create(['type' => SupplierType::Product, 'currency_id' => Currency::factory()->create(['code' => 'USD', 'rate' => 1.35])->id]);
    $invoice = invoiceFor($supplier, 'F-USD', '10.01');

    expect(payablesBalance(LedgerAccount::ACCOUNTS_PAYABLE))->toBe(-1351);

    pay($supplier, [$invoice->id => ['amount' => Money::parse(5)]], Money::parse('6.60'));
    pay($supplier, [$invoice->id => ['amount' => Money::parse('5.01')]], Money::parse('6.80'));

    expect($invoice->fresh()->isPaid())->toBeTrue()
        ->and(payablesBalance(LedgerAccount::ACCOUNTS_PAYABLE))->toBe(0)
        ->and(payablesBalance(LedgerAccount::CASH_CAD))->toBe(-1340)
        ->and(payablesBalance(LedgerAccount::EXCHANGE_GAIN_LOSS))->toBe(-11);

    expect(fn () => pay($supplier, [invoiceFor($supplier, 'F-USD-2', '10')->id => ['amount' => Money::parse(10)]]))->toThrow(DomainException::class, 'dollars canadiens');
});

it('annule un paiement : les factures redeviennent dues et l\'écriture est renversée', function () {
    $supplier = Supplier::factory()->create(['type' => SupplierType::Product]);
    $invoice = invoiceFor($supplier, 'F-1', '100');
    $payment = pay($supplier, [$invoice->id => ['amount' => Money::parse(100)]]);

    Livewire::test(Payables::class)
        ->call('openCancel', $payment->id)
        ->call('cancelPayment')
        ->assertHasErrors('cancellationReason')
        ->set('cancellationReason', 'Chèque retourné')
        ->call('cancelPayment')
        ->assertHasNoErrors();

    expect($payment->fresh())->isCancelled()->toBeTrue()->cancellation_reason->toBe('Chèque retourné')
        ->and($invoice->fresh()->balanceDue())->toBeMoney(10000)
        ->and(payablesBalance(LedgerAccount::ACCOUNTS_PAYABLE))->toBe(-10000)
        ->and(payablesBalance(LedgerAccount::CASH_CAD))->toBe(0)
        ->and(fn () => app(CancelSupplierPayment::class)->handle(auth()->user(), $payment->fresh(), 'Encore'))->toThrow(DomainException::class);
});

it('réserve les paiements à supplier_payments.create', function () {
    $supplier = Supplier::factory()->create(['type' => SupplierType::Product]);
    $invoice = invoiceFor($supplier, 'F-1', '100');
    $viewer = User::factory()->withRole('salesman')->create();
    $viewer->givePermissionTo('supplier_payments.view');
    $this->actingAs($viewer);

    Livewire::test(Payables::class)->assertSee('F-1')->assertDontSee('Payer')->call('openPayment', $supplier->id)->assertForbidden();

    expect(fn () => pay($supplier, [$invoice->id => ['amount' => Money::parse(100)]]))->toThrow(AuthorizationException::class);
});

it('marque payées hors de l\'application les factures d\'avant la bascule, sans toucher celles au grand livre', function () {
    $old = SupplierInvoice::factory()->create(['invoice_number' => 'F-OLD', 'invoice_date' => '2026-09-15']);
    $recent = SupplierInvoice::factory()->create(['invoice_number' => 'F-NEW', 'invoice_date' => '2026-10-15']);
    $posted = invoiceFor(Supplier::factory()->create(), 'F-POSTED', '100', '2026-09-20');

    $this->artisan('invoices:mark-paid-outside')->assertFailed();

    $this->artisan('invoices:mark-paid-outside', ['--before' => '2026-10-01'])
        ->expectsOutputToContain('Factures marquées payées : 1')
        ->expectsOutputToContain('laissées dues : 1')
        ->assertSuccessful();

    expect($old->fresh()->paid_outside_at)->not->toBeNull()
        ->and($old->fresh()->balanceDue())->toBeMoney(0)
        ->and($recent->fresh()->paid_outside_at)->toBeNull()
        ->and($posted->fresh()->paid_outside_at)->toBeNull()
        ->and(SupplierInvoice::unpaid()->pluck('invoice_number')->sort()->values()->all())->toBe(['F-NEW', 'F-POSTED'])
        ->and(payablesBalance(LedgerAccount::ACCOUNTS_PAYABLE))->toBe(-10000);
});

it('marque une facture payée ailleurs depuis les comptes à payer, sauf si elle est au grand livre', function () {
    $old = SupplierInvoice::factory()->create(['invoice_number' => 'F-OLD']);
    $posted = invoiceFor(Supplier::factory()->create(), 'F-POSTED', '100');

    Livewire::test(Payables::class)
        ->call('markPaidOutside', $old->id)
        ->call('markPaidOutside', $posted->id);

    expect($old->fresh()->paid_outside_by)->toBe(auth()->id())
        ->and($posted->fresh()->paid_outside_at)->toBeNull()
        ->and(fn () => $old->fresh()->markPaidOutside())->toThrow(DomainException::class, 'déjà un paiement');
});
