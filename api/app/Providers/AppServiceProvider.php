<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Migration própria de personal_access_tokens (0001_01_01_000001); ignora a do Sanctum.
        Sanctum::ignoreMigrations();
    }

    public function boot(): void
    {
        //
    }
}
