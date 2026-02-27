<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name'              => fake()->name(),
            'email'             => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password'          => Hash::make('password'),
            'remember_token'    => Str::random(10),
            'balance'           => fake()->randomFloat(2, 0, 5000),
        ];
    }

    public function withBalance(float $balance): static
    {
        return $this->state(['balance' => $balance]);
    }

    public function unverified(): static
    {
        return $this->state(['email_verified_at' => null]);
    }
}
