<?php

use App\Livewire\Accounting\Settings;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    Role::create(['name' => 'visiteur', 'label' => 'Visiteur', 'level' => 0, 'guard_name' => 'web']);
});

it('n\'affiche que les onglets permis et ouvre le premier', function () {
    $user = User::factory()->withRole('visiteur')->create();
    $user->givePermissionTo(['taxes.view', 'currencies.view']);

    Livewire::actingAs($user)->test(Settings::class)
        ->assertSet('tab', 'taxes')
        ->assertSee(__('Devises'))
        ->assertDontSee(__('Paiements des clients'));
});

it('remplace un onglet demandé sans permission par le premier permis', function () {
    $user = User::factory()->withRole('visiteur')->create();
    $user->givePermissionTo('currencies.view');

    Livewire::actingAs($user)->withQueryParams(['tab' => 'taxes'])->test(Settings::class)
        ->assertSet('tab', 'currencies');
});

it('mène les anciennes adresses à leur onglet', function (string $route, string $tab) {
    $this->actingAs(User::factory()->withRole('admin')->create())
        ->get(route($route))
        ->assertRedirect(route('accounting.settings', ['tab' => $tab]));
})->with([
    ['accounting.payment-methods', 'payment-methods'],
    ['accounting.taxes', 'taxes'],
    ['accounting.currencies', 'currencies'],
]);
