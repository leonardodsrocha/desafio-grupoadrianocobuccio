<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Usuários demo pré-verificados
        User::firstOrCreate(
            ['email' => 'alice@demo.com'],
            [
                'name'              => 'Alice Silva',
                'document'          => '52998224725',
                'password'          => Hash::make('password'),
                'balance'           => 5000.00,
                'email_verified_at' => now(),
            ]
        );

        User::firstOrCreate(
            ['email' => 'bob@demo.com'],
            [
                'name'              => 'Bob Santos',
                'document'          => '11144477735',
                'password'          => Hash::make('password'),
                'balance'           => 1500.00,
                'email_verified_at' => now(),
            ]
        );

        User::firstOrCreate(
            ['email' => 'carol@demo.com'],
            [
                'name'              => 'Carol Mendes',
                'document'          => '11122233396',
                'password'          => Hash::make('password'),
                'balance'           => 250.00,
                'email_verified_at' => now(),
            ]
        );

        // Usuários extras aleatórios
        User::factory(7)->create();
    }
}
