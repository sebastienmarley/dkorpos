<?php

namespace Database\Factories;

use App\Enums\SupplierType;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => fake()->randomElement(SupplierType::cases()),
            'name' => fake()->company(),
            'address_civic' => (string) fake()->buildingNumber(),
            'address_street' => fake()->streetName(),
            'address_city' => fake()->city(),
            'address_province' => 'QC',
            'address_country' => 'CA',
            'address_postal_code' => str_replace(' ', '', fake()->postcode()),
            'phone' => fake()->optional()->numerify('(###)###-####'),
            'email' => fake()->optional()->companyEmail(),
            'account_number' => fake()->optional()->numerify('ACCT-#####'),
            'bank_account' => fake()->optional()->numerify('##########'),
            'order_email' => fake()->optional()->companyEmail(),
            'orderable' => true,
            'is_active' => true,
        ];
    }
}
