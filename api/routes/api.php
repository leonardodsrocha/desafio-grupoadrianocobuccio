<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FavoriteAccountController;
use App\Http\Controllers\Api\PixKeyController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Carteira Digital
|--------------------------------------------------------------------------
*/

// ─── Public: Health check ───────────────────────────────────────────────────
Route::get('/health', fn () => response()->json([
    'status'    => 'ok',
    'timestamp' => now()->toISOString(),
]))->name('health');

// ─── Public: Wallet config (delay seconds, etc.) ────────────────────────────
Route::get('/wallet-config', fn () => response()->json([
    'data' => [
        'doc_ted_delay_seconds' => (int) config('wallet.doc_ted_delay_seconds', 10),
    ],
]))->name('wallet-config');

// ─── Authentication ──────────────────────────────────────────────────────────
Route::prefix('auth')->name('auth.')->middleware('throttle:auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login',    [AuthController::class, 'login'])->name('login');
    // Public: async uniqueness check for CPF/CNPJ during registration.
    Route::get('/check-document', [AuthController::class, 'checkDocument'])->name('check-document');
    // Public: resend activation e-mail from login page (no token required).
    Route::post('/resend-verification-public', [AuthController::class, 'resendVerificationPublic'])->name('resend-verification-public');
    // Public: password reset flow.
    Route::post('/forgot-password',  [AuthController::class, 'forgotPassword'])->name('forgot-password');
    Route::post('/reset-password',   [AuthController::class, 'resetPassword'])->name('reset-password');
    // Email verification: signed URL clicked directly by the user's browser.
    Route::get('/verify-email/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->middleware('signed')
        ->name('verify-email');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout',              [AuthController::class, 'logout'])->name('logout');
        Route::get('/me',                   [AuthController::class, 'me'])->name('me');
        Route::post('/resend-verification', [AuthController::class, 'resendVerification'])->name('resend-verification');
    });
});

// ─── Protected routes ────────────────────────────────────────────────────────
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {

    // ── User / Account ───────────────────────────────────────────────────────
    Route::prefix('user')->name('user.')->group(function () {
        Route::get('/account', [UserController::class, 'account'])->name('account');
        Route::get('/lookup',  [UserController::class, 'lookup'])->name('lookup');
    });

    // ── PIX Keys ─────────────────────────────────────────────────────────────
    Route::prefix('pix-keys')->name('pix-keys.')->group(function () {
        Route::get('/',            [PixKeyController::class, 'index'])->name('index');
        Route::post('/',           [PixKeyController::class, 'store'])->name('store');
        Route::patch('/{id}/toggle', [PixKeyController::class, 'toggle'])->name('toggle');
        Route::delete('/{id}',     [PixKeyController::class, 'destroy'])->name('destroy');
    });

    // ── Favoritos ────────────────────────────────────────────────────────────
    Route::prefix('favorites')->name('favorites.')->group(function () {
        Route::get('/',        [FavoriteAccountController::class, 'index'])->name('index');
        Route::post('/',       [FavoriteAccountController::class, 'store'])->name('store');
        Route::delete('/{id}', [FavoriteAccountController::class, 'destroy'])->name('destroy');
    });

    // ── Wallet / Transactions ────────────────────────────────────────────────
    Route::prefix('transactions')->name('transactions.')->group(function () {
        Route::get('/',                              [TransactionController::class, 'index'])->name('index');
        Route::get('/{ulid}',                        [TransactionController::class, 'show'])->name('show');
        Route::post('/deposit',                      [TransactionController::class, 'deposit'])->name('deposit');
        Route::post('/transfer',                     [TransactionController::class, 'transfer'])->name('transfer');
        Route::post('/{ulid}/reverse',               [TransactionController::class, 'reverse'])->name('reverse');
    });
});
