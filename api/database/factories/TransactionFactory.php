<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Transaction\Enums\TransactionStatus;
use App\Domain\Transaction\Enums\TransactionType;
use App\Domain\Transaction\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition(): array
    {
        return [
            'ulid'        => (string) Str::ulid(),
            'type'        => TransactionType::DEPOSIT,
            'status'      => TransactionStatus::COMPLETED,
            'amount'      => fake()->randomFloat(2, 10, 1000),
            'description' => fake()->sentence(3),
            'sender_id'   => null,
            'recipient_id' => User::factory(),
            'metadata'    => [],
        ];
    }

    public function deposit(): static
    {
        return $this->state([
            'type'      => TransactionType::DEPOSIT,
            'sender_id' => null,
        ]);
    }

    public function transfer(): static
    {
        return $this->state(function () {
            return [
                'type'         => TransactionType::TRANSFER,
                'sender_id'    => User::factory(),
                'recipient_id' => User::factory(),
            ];
        });
    }

    public function completed(): static
    {
        return $this->state(['status' => TransactionStatus::COMPLETED]);
    }

    public function reversed(): static
    {
        return $this->state(['status' => TransactionStatus::REVERSED]);
    }
}
