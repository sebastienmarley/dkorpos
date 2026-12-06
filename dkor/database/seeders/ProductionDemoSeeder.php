<?php

namespace Database\Seeders;

use App\Models\customer;
use App\Models\CustomerOrder;
use App\Models\Product;
use App\Models\Store;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Les données de DemoDataSeeder, semées dans la base de production pour la bêta, autour de ce qui y existe déjà :
 *
 * - **Bureau chef** reste le bureau chef ;
 * - **St-Eustache** est l'entrepôt principal (tout le catalogue, expéditions) ;
 * - **Ste-Agathe-des-Monts** tient son propre stock (une partie du catalogue) ;
 * - **Rosemère** est servi par l'entrepôt de St-Eustache.
 *
 * Les usagers existants ne sont pas touchés : le premier administrateur actif pose les gestes de la démo. Des magasins,
 * seuls les champs vides sont remplis (adresse, téléphone, heures, facturation, entrepôts) ; noms, types et réglages
 * déjà saisis restent tels quels. Les employés de démo ont un courriel @example.com et chacun un mot de passe aléatoire
 * jamais affiché : un administrateur le réinitialise depuis leur fiche pour s'en servir.
 *
 * Refuse de rouler si la base contient déjà des fournisseurs, des produits, des clients ou des commandes.
 *
 * `php artisan db:seed --class=ProductionDemoSeeder --force`
 */
class ProductionDemoSeeder extends DemoDataSeeder
{
    protected function resolveAdmin(): User
    {
        if (Supplier::query()->exists() || Product::query()->exists() || customer::query()->exists() || CustomerOrder::query()->exists()) {
            throw new RuntimeException('La base contient déjà des fournisseurs, des produits, des clients ou des commandes : la démo n\'est semée que dans une base sans données.');
        }

        $this->call([ReferenceDataSeeder::class, CurrencySeeder::class, TaxSeeder::class]);

        return User::role('admin')->where('is_active', true)->orderBy('id')->first()
            ?? throw new RuntimeException('Aucun administrateur actif : lancez d\'abord php artisan app:create-admin.');
    }

    protected function prepareStores(): void
    {
        $this->headOffice = $this->existingStore('Bureau chef');
        $this->mainStore = $this->existingStore('St-Eustache');
        $this->secondStore = $this->existingStore('Ste-Agathe-des-Monts');
        $this->servedStore = $this->existingStore('Rosemère');

        $this->fillEmpty($this->headOffice, [
            'phone' => '(450)555-0100',
            ...$this->address('25', 'rue Saint-Eustache', 'Saint-Eustache', 'J7R2L3'),
            'opening_hours' => $this->openingHours(['monday', 'tuesday', 'wednesday', 'thursday', 'friday'], '08:30', '16:30'),
        ]);

        $this->fillEmpty($this->mainStore, [
            'phone' => '(450)555-0110',
            ...$this->address('505', 'boulevard Arthur-Sauvé', 'Saint-Eustache', 'J7R4X3'),
            'opening_hours' => $this->storeHours(true),
            'billing_store_id' => $this->headOffice->id,
            'shipping_warehouse_id' => $this->mainStore->id,
        ]);

        $this->fillEmpty($this->secondStore, [
            'phone' => '(819)555-0120',
            ...$this->address('250', 'rue Principale Est', 'Sainte-Agathe-des-Monts', 'J8C1K7'),
            'opening_hours' => $this->storeHours(false),
            'billing_store_id' => $this->headOffice->id,
            'shipping_warehouse_id' => $this->secondStore->id,
        ]);

        $this->fillEmpty($this->servedStore, [
            'phone' => '(450)555-0130',
            ...$this->address('401', 'boulevard Labelle', 'Rosemère', 'J7A3T2'),
            'opening_hours' => $this->storeHours(false),
            'billing_store_id' => $this->headOffice->id,
            'warehouse_store_id' => $this->mainStore->id,
            'shipping_warehouse_id' => $this->mainStore->id,
        ]);
    }

    protected function storeCode(Store $store): string
    {
        return $store->is($this->servedStore) ? 'ros' : 'sad';
    }

    protected function employeeEmailDomain(): string
    {
        return 'example.com';
    }

    protected function employeeCredentials(): array
    {
        return ['password' => Hash::make(Str::password(32))];
    }

    protected function customerCities(): array
    {
        return [
            [$this->mainStore, 'Saint-Eustache', 'J7R', 60],
            [$this->secondStore, 'Sainte-Agathe-des-Monts', 'J8C', 45],
            [$this->servedStore, 'Rosemère', 'J7A', 45],
        ];
    }

    protected function localSuppliers(): array
    {
        return [
            'service' => ['name' => 'Installations Pro-Laurentides', ...$this->address('1150', 'boulevard Grignon', 'Saint-Jérôme', 'J7Y3S7')],
            'carrier' => ['name' => 'Transport Purolator', ...$this->address('13500', 'boulevard du Curé-Labelle', 'Mirabel', 'J7J1G9')],
        ];
    }

    private function existingStore(string $name): Store
    {
        return Store::query()->where('name', $name)->first()
            ?? throw new RuntimeException("Magasin « {$name} » introuvable : la démo de production s'appuie sur les magasins existants.");
    }

    /**
     * Donne au magasin les valeurs voulues, seulement pour les champs encore vides.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function fillEmpty(Store $store, array $attributes): void
    {
        $store->update(array_filter(
            $attributes,
            fn (string $column): bool => blank($store->getAttribute($column)),
            ARRAY_FILTER_USE_KEY,
        ));
    }
}
