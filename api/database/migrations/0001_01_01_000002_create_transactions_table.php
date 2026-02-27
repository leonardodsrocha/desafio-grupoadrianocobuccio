<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('ulid', 26)->unique()->index();

            // Type: deposit | transfer | reversal
            $table->string('type', 20)->index();

            // Status: pending | completed | reversed | failed
            $table->string('status', 20)->index();

            $table->decimal('amount', 15, 2);
            $table->string('description')->nullable();

            // Sender is nullable (deposits have no sender)
            $table->foreignId('sender_id')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();

            $table->foreignId('recipient_id')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();

            // Self-referencing: ID of the reversal transaction that cancelled this one
            $table->unsignedBigInteger('reversed_by_id')->nullable()->index();
            $table->foreign('reversed_by_id')
                  ->references('id')
                  ->on('transactions')
                  ->nullOnDelete();

            $table->json('metadata')->nullable();

            $table->softDeletes();
            $table->timestamps();

            // Composite indexes for common queries
            $table->index(['sender_id', 'created_at']);
            $table->index(['recipient_id', 'created_at']);
            $table->index(['status', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
