<?php

use App\Enums\InventoryCountStatus;
use App\Models\InventoryCount;
use App\Models\InventoryCountSheet;
use App\Models\Role;
use App\Models\User;
use App\Support\Navigation;

beforeEach(function () {
    Role::create(['name' => 'visiteur', 'label' => 'Visiteur', 'level' => 0, 'guard_name' => 'web']);
});

/**
 * @return list<string>
 */
function navigationRoutes(User $user): array
{
    return array_column(array_merge(...array_column(app(Navigation::class)->sections($user), 'items')), 'route');
}

it('ne montre que les pages permises', function () {
    $user = User::factory()->withRole('visiteur')->create();
    $user->givePermissionTo(['customers.view', 'products.view']);

    expect(navigationRoutes($user))->toBe(['home', 'stats.index', 'customers.index', 'products.index']);
});

it('ne montre « Mes comptes » qu\'avec une feuille assignée dans une prise en cours', function () {
    $user = User::factory()->withRole('visiteur')->create();
    $user->givePermissionTo('inventory.count');

    expect(navigationRoutes($user))->not->toContain('inventory.my-counts');

    InventoryCountSheet::factory()->create([
        'assigned_to' => $user->id,
        'inventory_count_id' => InventoryCount::factory()->create(['status' => InventoryCountStatus::Finalized])->id,
    ]);

    expect(navigationRoutes($user))->not->toContain('inventory.my-counts');

    InventoryCountSheet::factory()->create(['assigned_to' => $user->id]);

    expect(navigationRoutes($user))->toContain('inventory.my-counts');
});

it('masque les sections sans page permise', function () {
    $user = User::factory()->withRole('visiteur')->create();
    $user->givePermissionTo('taxes.view');

    $headings = array_column(app(Navigation::class)->sections($user), 'heading');

    expect($headings)->toBe([null, 'Comptabilité']);
});

it('sépare les groupes de la comptabilité, sans séparateur pour un groupe masqué', function (array $permissions, array $expected) {
    $user = User::factory()->withRole('visiteur')->create();
    $user->givePermissionTo($permissions);

    $section = collect(app(Navigation::class)->sections($user))->firstWhere('heading', 'Comptabilité');

    expect(array_column($section['items'], 'separated', 'route'))->toBe($expected);
})->with([
    'tous les groupes' => [['invoices.view', 'ledger.view', 'payroll.view'], [
        'accounting.invoices' => false,
        'accounting.ledger' => true,
        'accounting.journal' => false,
        'accounting.statements' => false,
        'accounting.payroll' => true,
    ]],
    'sans le groupe fournisseurs' => [['ledger.view', 'taxes.view'], [
        'accounting.ledger' => false,
        'accounting.journal' => false,
        'accounting.statements' => false,
        'accounting.settings' => true,
    ]],
]);

it('garde l\'accueil et trois pages prioritaires dans les onglets mobiles', function () {
    $user = User::factory()->withRole('visiteur')->create();
    $user->givePermissionTo(['customers.view', 'customer_orders.view', 'deliveries.handle', 'receptions.view', 'products.view']);

    $navigation = app(Navigation::class);
    $tabs = $navigation->bottomTabs($navigation->sections($user));

    expect(array_column($tabs, 'route'))->toBe(['home', 'customer-orders.index', 'deliveries.mine', 'receptions.index']);
});

it('affiche le menu, la recherche et les onglets dans le layout', function () {
    $user = User::factory()->withRole('visiteur')->create();
    $user->givePermissionTo('customers.view');

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('data-test="navigation-drawer"', false)
        ->assertSee('data-test="spotlight"', false)
        ->assertSee('data-test="bottom-tabs"', false)
        ->assertSee(route('customers.index'))
        ->assertDontSee(route('suppliers.index'));
});
