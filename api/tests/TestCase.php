<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Routing\Middleware\ThrottleRequests;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // Desabilita rate limiting globalmente nos testes.
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    /**
     * Usa o guard 'sanctum' por padrão, já que todas as rotas protegidas
     * da API requerem autenticação via Sanctum.
     */
    public function actingAs(Authenticatable $user, $guard = 'sanctum'): static
    {
        return parent::actingAs($user, $guard);
    }
}
