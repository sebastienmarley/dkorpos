<?php

use App\Models\customer;
use App\Models\CustomerOrder;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\ProductionDemoSeeder;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Support\Facades\Hash;

/**
 * Base comme en production : les magasins et les administrateurs créés à la main, sans autre donnée.
 *
 * @return array{stores: array<string, Store>, users: list<User>}
 */
function productionBase(): array
{
    test()->seed(ReferenceDataSeeder::class);
    $blank = ['phone' => null, 'email' => null];

    $stores = [
        'Bureau chef' => Store::factory()->virtual()->create(['name' => 'Bureau chef', ...$blank]),
        'St-Eustache' => Store::factory()->create(['name' => 'St-Eustache', ...$blank]),
        'Ste-Agathe-des-Monts' => Store::factory()->create(['name' => 'Ste-Agathe-des-Monts', ...$blank]),
        'Rosemère' => Store::factory()->create(['name' => 'Rosemère', 'phone' => '(450)555-9999', 'email' => null]),
    ];

    $users = collect(['admin', 'owner', 'admin'])
        ->map(fn (string $role): User => User::factory()->withRole($role)->create(['store_id' => $stores['Bureau chef']->id]))
        ->all();

    return ['stores' => $stores, 'users' => $users];
}

it('sème la démo autour des magasins et des usagers de production sans les modifier', function () {
    ['stores' => $stores, 'users' => $users] = productionBase();
    $usersBefore = collect($users)->map(fn (User $user): array => [...$user->fresh()->getAttributes(), 'roles' => $user->getRoleNames()->all()]);

    $this->seed(ProductionDemoSeeder::class);

    foreach ($users as $index => $user) {
        expect([...$user->fresh()->getAttributes(), 'roles' => $user->fresh()->getRoleNames()->all()])->toBe($usersBefore[$index]);
    }

    $storesAfter = collect($stores)->map->fresh();
    expect(Store::query()->count())->toBe(4)
        ->and($storesAfter->map->name->values()->all())->toBe(array_keys($stores))
        ->and($storesAfter['Rosemère']->phone)->toBe('(450)555-9999')
        ->and($storesAfter['Rosemère']->warehouse_store_id)->toBe($stores['St-Eustache']->id)
        ->and($storesAfter['St-Eustache']->address_city)->toBe('Saint-Eustache')
        ->and($storesAfter->except('Bureau chef')->every(fn (Store $store): bool => $store->billing_store_id === $stores['Bureau chef']->id))->toBeTrue()
        ->and(CustomerOrder::query()->whereIn('store_id', $storesAfter->except('Bureau chef')->pluck('id'))->distinct()->count('store_id'))->toBe(3)
        ->and(customer::query()->where('address_city', 'Rosemère')->exists())->toBeTrue();

    $employees = User::query()->whereNotIn('id', collect($users)->pluck('id'))->get();
    expect($employees)->not->toBeEmpty()
        ->and($employees->every(fn (User $employee): bool => str_ends_with($employee->email, '@example.com') && ! Hash::check('password', $employee->password)))->toBeTrue()
        ->and($employees->pluck('password')->unique())->toHaveCount($employees->count());

    $this->artisan('ledger:check')->expectsOutputToContain('concorde avec les documents')->assertSuccessful();
})->group('demo-seeder');

it('refuse de semer la démo dans une base qui a déjà des données', function () {
    productionBase();
    customer::factory()->create();

    $this->seed(ProductionDemoSeeder::class);
})->throws(RuntimeException::class, 'La base contient déjà')->group('demo-seeder');
