<?php

declare(strict_types=1);

namespace App\Domain\Transaction\Models;

use App\Domain\Transaction\Enums\TransactionStatus;
use App\Domain\Transaction\Enums\TransactionType;
use App\Models\User;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Transaction extends Model
{
    use HasFactory;
    use SoftDeletes;

    /** Aponta para o factory correto ignorando a convenção de caminho DDD. */
    protected static function newFactory(): Factory
    {
        return TransactionFactory::new();
    }
    use LogsActivity;

    protected $fillable = [
        'ulid',
        'type',
        'status',
        'amount',
        'description',
        'sender_id',
        'recipient_id',
        'reversed_by_id',
        'metadata',
    ];

    protected $casts = [
        'type'     => TransactionType::class,
        'status'   => TransactionStatus::class,
        'amount'   => 'decimal:2',
        'metadata' => 'array',
    ];

    // ─── Spatie Activity Log ──────────────────────────────────────────────────

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->useLogName('transactions')
            ->setDescriptionForEvent(fn (string $event) => "Transaction {$event}");
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function reversedBy(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'reversed_by_id');
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopeForUser(\Illuminate\Database\Eloquent\Builder $query, int $userId): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where(function (\Illuminate\Database\Eloquent\Builder $q) use ($userId): void {
            $q->where('sender_id', $userId)
              ->orWhere('recipient_id', $userId);
        });
    }

    public function scopeCompleted(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('status', TransactionStatus::COMPLETED);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function isReversible(): bool
    {
        return $this->status->isReversible() && is_null($this->reversed_by_id);
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $transaction): void {
            if (empty($transaction->ulid)) {
                $transaction->ulid = (string) \Illuminate\Support\Str::ulid();
            }
        });
    }
}
