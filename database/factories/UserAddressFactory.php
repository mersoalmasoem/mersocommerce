<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\UserAddress>
 */
class UserAddressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'recipient_name' => fake()->name(),
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => fake()->randomElement(['Bandung', 'Sumedang', 'Cimahi']),
            'district' => fake()->word(),
            'village' => fake()->word(),
            'postal_code' => '40115',
            'address_line' => fake()->streetAddress(),
            'is_primary' => false,
        ];
    }
}
