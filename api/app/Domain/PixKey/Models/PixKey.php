<?php

namespace App\Domain\PixKey\Models;

use App\Domain\PixKey\Enums\PixKeyType;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PixKey extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'key',
        'status',
    ];

    protected $casts = [
        'type'   => PixKeyType::class,
        'status' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isEmail(): bool
    {
        return $this->type === PixKeyType::EMAIL;
    }

    public function isDocument(): bool
    {
        return $this->type === PixKeyType::DOCUMENT;
    }

    /** Email and document keys are immutable (cannot be deleted). */
    public function isImmutable(): bool
    {
        return $this->isEmail() || $this->isDocument();
    }
}
