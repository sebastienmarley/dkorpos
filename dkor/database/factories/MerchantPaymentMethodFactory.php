<?php

namespace Database\Factories;

use App\Models\LedgerAccount;
use App\Models\MerchantPaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MerchantPaymentMethod>
 */
class MerchantPaymentMethodFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('Mode ??-###'),
            'ledger_account_id' => fn () => LedgerAccount::forKey(LedgerAccount::CASH_CAD)->id,
            'is_active' => true,
        ];
    }
}
