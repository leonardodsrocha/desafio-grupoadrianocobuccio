<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\FavoriteAccount\Models\FavoriteAccount;
use App\Domain\FavoriteAccount\Repositories\FavoriteAccountRepository;
use App\Domain\FavoriteAccount\Repositories\FavoriteAccountRepositoryInterface;
use App\Domain\PixKey\Repositories\PixKeyRepository;
use App\Domain\PixKey\Repositories\PixKeyRepositoryInterface;
use App\Domain\Transaction\Models\Transaction;
use App\Domain\Transaction\Repositories\TransactionRepository;
use App\Domain\Transaction\Repositories\TransactionRepositoryInterface;
use App\Domain\User\Repositories\UserRepository;
use App\Domain\User\Repositories\UserRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            UserRepositoryInterface::class,
            fn ($app) => new UserRepository($app->make(\App\Models\User::class))
        );

        $this->app->bind(
            TransactionRepositoryInterface::class,
            fn ($app) => new TransactionRepository($app->make(Transaction::class))
        );

        $this->app->bind(
            FavoriteAccountRepositoryInterface::class,
            fn ($app) => new FavoriteAccountRepository($app->make(FavoriteAccount::class))
        );

        $this->app->bind(
            PixKeyRepositoryInterface::class,
            fn ($app) => new PixKeyRepository()
        );
    }
}
