<?php

declare(strict_types=1);

namespace App\Events;

use App\Domain\PixKey\Models\PixKey;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class PixKeyToggled
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly PixKey $pixKey,
        public readonly User   $user,
        public readonly bool   $activated,
    ) {}
}
