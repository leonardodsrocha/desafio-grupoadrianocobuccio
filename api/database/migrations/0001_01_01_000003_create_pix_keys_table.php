<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pix_keys', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            // 'email' | 'phone' | 'document'
            $table->string('type', 20);

            // Normalized value: email lowercase, phone/document digits only
            $table->string('key', 100)->unique();

            // true = active, false = inactive
            $table->boolean('status')->default(true);

            $table->timestamps();

            // One key per type per user (e.g. only one phone PIX key per user)
            $table->unique(['user_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pix_keys');
    }
};
