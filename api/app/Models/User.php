<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\PixKey\Models\PixKey;
use App\Domain\Transaction\Models\Transaction;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class User extends Authenticatable implements MustVerifyEmailContract
{
    use HasApiTokens;
    use HasFactory;
    use MustVerifyEmail;
    use Notifiable;
    use LogsActivity;

    protected $fillable = [
        'name',
        'email',
        'password',
        'balance',
        'document',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
        'balance'           => 'decimal:2',
    ];

    // ─── Model events ─────────────────────────────────────────────────────────

    protected static function booted(): void
    {
        static::creating(function (self $user): void {
            if (empty($user->account_number)) {
                $user->account_number = static::generateUniqueAccountNumber();
            }
        });

        // O documento (CPF/CNPJ) é imutável após a criação do registro.
        static::updating(function (self $user): void {
            if ($user->isDirty('document') && $user->getOriginal('document') !== null) {
                $user->document = $user->getOriginal('document');
            }
        });
    }

    // ─── Account number generation ────────────────────────────────────────────

    /**
     * Generate a unique account number in the format xxxxxx-x.
     * The check digit is: sum_of_digits % 9 (0–8).
     */
    public static function generateUniqueAccountNumber(): string
    {
        do {
            $number     = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $checkDigit = array_sum(str_split($number)) % 9;
            $candidate  = "{$number}-{$checkDigit}";
        } while (static::where('account_number', $candidate)->exists());

        return $candidate;
    }

    // ─── Spatie Activity Log ──────────────────────────────────────────────────

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'balance', 'document'])
            ->logOnlyDirty()
            ->useLogName('users')
            ->setDescriptionForEvent(fn (string $event) => "User {$event}");
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function sentTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'sender_id');
    }

    public function receivedTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'recipient_id');
    }

    public function pixKeys(): HasMany
    {
        return $this->hasMany(PixKey::class);
    }

    // ─── Balance helpers ──────────────────────────────────────────────────────

    public function getBalanceAttribute(mixed $value): float
    {
        return (float) $value;
    }

    public function hasEnoughBalance(float $amount): bool
    {
        return $this->balance >= $amount;
    }
}
