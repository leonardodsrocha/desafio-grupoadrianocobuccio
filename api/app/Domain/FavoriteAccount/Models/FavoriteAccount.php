<?php

declare(strict_types=1);

namespace App\Domain\FavoriteAccount\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class FavoriteAccount extends Model
{
    use LogsActivity;

    protected $table = 'favorite_accounts';

    protected $fillable = [
        'user_id',
        'favorite_user_id',
    ];

    // ─── Spatie Activity Log ──────────────────────────────────────────────────

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->useLogName('favorite_accounts')
            ->setDescriptionForEvent(fn (string $event) => "FavoriteAccount {$event}");
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    /** Usuário dono da lista de favoritos */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Conta favorita */
    public function favoriteUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'favorite_user_id');
    }
}
