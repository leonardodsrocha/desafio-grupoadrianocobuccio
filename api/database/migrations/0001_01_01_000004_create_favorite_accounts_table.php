<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorite_accounts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            $table->foreignId('favorite_user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            $table->timestamps();

            // A user cannot favourite the same recipient twice
            $table->unique(['user_id', 'favorite_user_id'], 'ux_favorite_accounts_user_favorite');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorite_accounts');
    }
};
