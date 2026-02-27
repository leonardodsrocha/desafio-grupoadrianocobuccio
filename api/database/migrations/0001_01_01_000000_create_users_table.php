<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');

            $table->string('email')->unique();

            // CPF or CNPJ — only digits, max 14 chars (CNPJ). Nullable because
            // existing data may not have it and registration may allow it later.
            $table->string('document', 14)->nullable()->unique();

            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');

            $table->decimal('balance', 15, 2)->default(0.00);

            // Auto-generated immutable account number (xxxxxx-d)
            $table->string('account_number', 8)->nullable()->unique();

            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
