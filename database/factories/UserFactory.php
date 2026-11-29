<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'nrp'           => $this->faker->unique()->numerify('####'),
            'username'      => $this->faker->unique()->userName,
            'password' => Hash::make('password'),
            'email'         => $this->faker->unique()->safeEmail,
            'email_verified_at' => now(),
            'full_name'     => $this->faker->name,
            'phone'         => $this->faker->phoneNumber,
            'join_date'     => now()->toDateString(),
            'is_active'     => true,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }
}
