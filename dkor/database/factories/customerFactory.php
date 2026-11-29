<?php

namespace Database\Factories;

use App\Models\customer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<customer>
 */
class customerFactory extends Factory
{
    protected $model = customer::class;

    /**
     * Cellulaire fictif (555)55#-#### et courriel nomprenom##@example.com, tiré du nom et du prénom du client.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $firstname = fake()->firstName();
        $lastname = fake()->lastName();
        $emailName = preg_replace('/[^a-z]/', '', Str::lower(Str::ascii($lastname.$firstname)));

        return [
            'firstname' => $firstname,
            'lastname' => $lastname,
            'phone' => null,
            'cellphone' => fake()->numerify('(555)55#-####'),
            'email' => fake()->unique()->numerify($emailName.'##@example.com'),
            'address_civic' => (string) fake()->buildingNumber(),
            'address_street' => fake()->streetName(),
            'address_city' => fake()->city(),
            'address_province' => fake()->randomElement(['QC', 'ON', 'BC', 'AB', 'MB', 'SK', 'NB', 'NS', 'PE', 'NL', 'NT', 'NU', 'YT']),
            'address_country' => 'CA',
        ];
    }

    public function withoutEmail(): static
    {
        return $this->state(fn () => ['email' => null]);
    }
}
