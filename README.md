<div align="center">

# Carteira Digital

### Desafio Técnico — Grupo Adriano Cobuccio

[![PHP](https://img.shields.io/badge/PHP-8.1-777BB4?style=flat-square&logo=php)](https://php.net)
[![Laravel](https://img.shields.io/badge/Laravel-10-FF2D20?style=flat-square&logo=laravel)](https://laravel.com)
[![Vue](https://img.shields.io/badge/Vue-3-4FC08D?style=flat-square&logo=vue.js)](https://vuejs.org)
[![Tests](https://img.shields.io/badge/tests-89%20passing-brightgreen?style=flat-square&logo=phpunit)](./api/tests)
[![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?style=flat-square&logo=docker)](./docker-compose.yml)

API RESTful de carteira financeira com frontend SPA, transferências PIX e DOC/TED, chaves Pix, favoritos, verificação de e-mail e mais.

</div>

---

Agradeço imensamente ao **Grupo Adriano Cobuccio** pela oportunidade e pelo espaço para demonstrar meu trabalho. Receber este desafio foi muito significativo, e me dediquei a entregá-lo com o máximo de qualidade e cuidado.

Durante o desenvolvimento, fui além do escopo original: à medida que construía o sistema, novas ideias surgiam naturalmente — chaves Pix, transferências DOC/TED assíncronas, verificação de e-mail, frontend completo em Vue 3, entre outros. Cada funcionalidade extra foi pensada para tornar o projeto mais completo e próximo de um produto real, sempre respeitando boas práticas de arquitetura, clean code e segurança.

Foi um projeto do qual genuinamente me orgulho. Consegui aplicar DDD, Repository Pattern, testes automatizados, Docker multi-container, filas assíncronas e muito mais — e o resultado ficou acima do que eu esperava ao começar. Espero que reflita bem minha forma de pensar e construir software.

---

## Índice

- [O Desafio](#o-desafio)
- [Além do Desafio](#além-do-desafio)
- [Stack](#stack)
- [Inicialização Rápida](#inicialização-rápida)
- [URLs](#urls)
- [Usuários Demo](#usuários-demo)
- [Arquitetura](#arquitetura)
- [API Reference](#api-reference)
- [Decisões Técnicas](#decisões-técnicas)
- [Testes](#testes)
- [Variáveis de Ambiente](#variáveis-de-ambiente)

---

## O Desafio

O projeto foi desenvolvido como resposta ao seguinte desafio:

> *Criar uma interface funcional equivalente a uma carteira financeira em que os usuários possam realizar transferência de saldo e depósito.*

**Requisitos obrigatórios:**
- [x] Cadastro de usuários
- [x] Autenticação
- [x] Depósito de saldo
- [x] Transferência de saldo entre usuários
- [x] Validação de saldo antes de transferir
- [x] Saldo negativo + depósito acrescenta o valor corretamente
- [x] Reversão de transações (depósitos e transferências)

**Diferenciais sugeridos (todos implementados):**
- [x] Docker
- [x] Testes de integração (Feature Tests)
- [x] Testes unitários (Unit Tests)
- [x] Documentação (README + OpenAPI/Swagger)
- [x] Observabilidade (Activity Log via Spatie)

---

## Além do Desafio

Funcionalidades implementadas que **não foram solicitadas**, mas demonstram profundidade técnica:

| # | Funcionalidade | Descrição |
|---|---------------|-----------|
| 1 | **Frontend SPA** | Vue 3 + Bootstrap 5 + Bootstrap Icons + Pinia + Vue Router (7 views completas) |
| 2 | **Chaves Pix** | Cadastro, ativação/desativação e exclusão de chaves (e-mail, CPF/CNPJ, celular) |
| 3 | **Contas Favoritas** | Sistema de favoritos para agilizar transferências recorrentes |
| 4 | **Transferência DOC/TED** | Modalidade assíncrona via Queue/Job com delay configurável |
| 5 | **Verificação de e-mail** | Fluxo completo: envio, validação por link assinado, reenvio |
| 6 | **Redefinição de senha** | Forgot/reset password por e-mail com token seguro |
| 7 | **Mailpit** | Servidor SMTP local para captura de todos os e-mails em desenvolvimento |
| 8 | **Número de conta** | Gerado automaticamente no cadastro (formato `xxxxxx-d`) |
| 9 | **Lookup de destinatário** | Busca por chave Pix ou número de conta antes de transferir |
| 10 | **ULID** | Identificador público único e não-sequencial em transações |
| 11 | **Rate Limiting** | `throttle:auth` (rotas públicas) e `throttle:api` (rotas protegidas) |
| 12 | **Soft Delete** | Transações nunca são removidas permanentemente |
| 13 | **Activity Log** | Auditoria completa de ações via Spatie ActivityLog |
| 14 | **Redis** | Cache, filas e sessões desacoplados e escaláveis |
| 15 | **Anti-deadlock** | Transferências trancam usuários em ordem crescente de ID |
| 16 | **Health check** | Endpoint `/api/health` para monitoramento |
| 17 | **Mascaramento de dados** | Chaves Pix exibidas mascaradas na resposta da API |
| 18 | **Queue Worker** | Container dedicado para processamento assíncrono de DOC/TED |

---

## Stack

| Camada | Tecnologia | Versão |
|--------|-----------|--------|
| Backend | PHP + Laravel | 8.1 / 10 |
| Frontend | Vue 3 + Bootstrap 5 + Bootstrap Icons + Pinia + Vite | — |
| Banco de dados | MySQL | 8.0 |
| Cache / Filas / Sessões | Redis | 7 |
| Servidor web | Nginx | 1.25 |
| E-mail (dev) | Mailpit | latest |
| Containerização | Docker + Docker Compose | — |

---

## Inicialização Rápida

```bash
git clone <repo-url>
cd DesafioGrupoAdriano
docker compose up -d
```

**Pronto.** O entrypoint cuida de tudo automaticamente:

1. `composer install` — instala dependências PHP
2. `php artisan key:generate` — gera a chave de criptografia
3. `php artisan migrate` — cria todas as tabelas
4. `php artisan db:seed` — popula usuários demo (somente em banco vazio)

> **Pré-requisitos:** Docker Engine ≥ 24 e Docker Compose ≥ 2.20.

---

## URLs

| Serviço | URL | Descrição |
|---------|-----|-----------|
| Frontend | http://localhost:9000 | SPA Vue 3 |
| API | http://localhost:8000/api | Laravel + Nginx |
| Health | http://localhost:8000/api/health | Status da aplicação |
| Mailpit | http://localhost:8025 | Visualizar e-mails enviados |
| Swagger | `/openapi.yaml` | Especificação OpenAPI 3.0 |

---

## Usuários Demo

Criados automaticamente pelo seeder na primeira inicialização.

| Nome | E-mail | Senha | Saldo | CPF |
|------|--------|-------|-------|-----|
| Alice Silva | alice@demo.com | password | R$ 5.000,00 | 529.982.247-25 |
| Bob Santos | bob@demo.com | password | R$ 1.500,00 | 111.444.777-35 |
| Carol Mendes | carol@demo.com | password | R$ 250,00 | 111.222.333-96 |

> Todos os usuários demo têm e-mail pré-verificado e podem fazer login imediatamente.

---

## Arquitetura

### Estrutura do Projeto

```
.
├── api/                            # Backend Laravel
│   ├── app/
│   │   ├── Domain/                 # Camada de Domínio (DDD)
│   │   │   ├── FavoriteAccount/    # DTOs, Exceptions, Models, Repositories
│   │   │   ├── PixKey/             # Enums, Models, Repositories
│   │   │   ├── Transaction/        # Enums, DTOs, Models, Exceptions, Repositories
│   │   │   └── User/               # Repositories
│   │   ├── Http/
│   │   │   ├── Controllers/Api/    # AuthController, TransactionController...
│   │   │   ├── Requests/           # Form Requests (validação de entrada)
│   │   │   └── Resources/          # API Resources (serialização de saída)
│   │   ├── Jobs/
│   │   │   └── ProcessDocTedTransfer.php  # Job assíncrono DOC/TED
│   │   ├── Services/               # WalletService, AuthService, FavoriteAccountService
│   │   ├── Rules/                  # ValidDocument (CPF/CNPJ)
│   │   └── Providers/
│   │       └── RepositoryServiceProvider.php
│   ├── database/
│   │   ├── migrations/
│   │   ├── factories/
│   │   └── seeders/
│   └── tests/
│       ├── Unit/
│       │   ├── Rules/              # ValidDocumentTest (16 casos)
│       │   └── Services/           # WalletServiceTest (6 casos)
│       └── Feature/Api/
│           ├── AuthTest.php        # 15 casos
│           ├── TransactionTest.php # 16 casos
│           ├── PixKeyTest.php      # 12 casos
│           ├── FavoriteAccountTest # 9 casos
│           ├── PasswordResetTest   # 7 casos
│           └── UserTest.php        # 8 casos
│
├── src/                            # Frontend Vue 3
│   ├── views/
│   │   ├── LoginView.vue
│   │   ├── RegisterView.vue
│   │   ├── DashboardView.vue
│   │   ├── TransactionsView.vue
│   │   ├── TransferView.vue
│   │   ├── DepositView.vue
│   │   └── PixKeyView.vue
│   ├── components/
│   ├── stores/                     # Pinia (auth)
│   ├── services/                   # authService, walletService
│   └── router/
│
├── docker/
│   ├── php/                        # Dockerfile + entrypoint + config
│   ├── nginx/                      # Configuração do proxy reverso
│   ├── mysql/                      # my.cnf
│   └── node/                       # Dockerfile do frontend
│
└── docker-compose.yml              # 7 serviços orquestrados
```

### Diagrama do Banco de Dados

![Diagrama do Banco de Dados](docs/database-diagram.png)

---

## API Reference

> Documentação completa com schemas em `openapi.yaml` (OpenAPI 3.0).

### Público — Autenticação

| Método | Endpoint | Descrição |
|--------|----------|-----------|
| `POST` | `/api/auth/register` | Cadastrar novo usuário |
| `POST` | `/api/auth/login` | Login — retorna Bearer token |
| `POST` | `/api/auth/forgot-password` | Solicitar link de redefinição de senha |
| `POST` | `/api/auth/reset-password` | Redefinir senha com token |
| `GET` | `/api/auth/check-document?document=` | Checar disponibilidade de CPF/CNPJ |
| `POST` | `/api/auth/resend-verification-public` | Reenviar e-mail de ativação |
| `GET` | `/api/auth/verify-email/{id}/{hash}` | Ativar conta (link por e-mail) |

### Autenticado — Sessão

| Método | Endpoint | Descrição |
|--------|----------|-----------|
| `POST` | `/api/auth/logout` | Encerrar sessão |
| `GET` | `/api/auth/me` | Perfil do usuário autenticado |
| `POST` | `/api/auth/resend-verification` | Reenviar ativação (autenticado) |

### Autenticado — Conta

| Método | Endpoint | Descrição |
|--------|----------|-----------|
| `GET` | `/api/user/account` | Número de conta e saldo |
| `GET` | `/api/user/lookup?type=&query=` | Buscar destinatário por chave Pix ou número de conta |

### Autenticado — Chaves Pix

| Método | Endpoint | Descrição |
|--------|----------|-----------|
| `GET` | `/api/pix-keys` | Listar chaves Pix |
| `POST` | `/api/pix-keys` | Cadastrar chave de telefone |
| `PATCH` | `/api/pix-keys/{id}/toggle` | Ativar/desativar chave |
| `DELETE` | `/api/pix-keys/{id}` | Remover chave de telefone |

### Autenticado — Favoritos

| Método | Endpoint | Descrição |
|--------|----------|-----------|
| `GET` | `/api/favorites` | Listar contas favoritas |
| `POST` | `/api/favorites` | Adicionar favorito |
| `DELETE` | `/api/favorites/{id}` | Remover favorito |

### Autenticado — Transações

| Método | Endpoint | Descrição |
|--------|----------|-----------|
| `GET` | `/api/transactions` | Listar transações paginadas |
| `GET` | `/api/transactions/{ulid}` | Detalhes de uma transação |
| `POST` | `/api/transactions/deposit` | Depositar |
| `POST` | `/api/transactions/transfer` | Transferir (PIX ou DOC/TED) |
| `POST` | `/api/transactions/{ulid}/reverse` | Estornar |

**Exemplos de payload de transferência:**
```json
// PIX — liquidação imediata
{
  "transfer_type": "pix",
  "recipient_pix_key": "11999990000",
  "amount": 150.00,
  "description": "Pagamento"
}

// DOC/TED — débito imediato, crédito assíncrono
{
  "transfer_type": "doc_ted",
  "recipient_account": "123456-7",
  "amount": 150.00
}
```

---

## Decisões Técnicas

### Repository Pattern
Repositórios definidos como interfaces (`UserRepositoryInterface`, `TransactionRepositoryInterface`, etc.) e injetados por DI. As implementações concretas são vinculadas no `RepositoryServiceProvider`, facilitando trocas e mocks em testes.

### DDD-Inspired
Lógica de domínio isolada em `app/Domain/` por contexto (`Transaction`, `User`, `PixKey`, `FavoriteAccount`). Entidades de negócio não conhecem a camada HTTP. Serviços de aplicação (`WalletService`, `AuthService`) orquestram os domínios.

### Proteção Contra Deadlock
Transferências PIX sempre adquirem lock nos dois usuários **em ordem crescente de ID**. Isso garante que concorrências não resultem em deadlock no banco de dados.

```php
// Exemplo simplificado de WalletService::transferPix()
$ids = collect([$senderId, $recipientId])->sort()->values();
$first  = $this->userRepository->lockForUpdate($ids[0]);
$second = $this->userRepository->lockForUpdate($ids[1]);
```

### PIX vs DOC/TED
- **PIX**: Execução síncrona dentro de `DB::transaction()`. Ambos saldos são atualizados atomicamente.
- **DOC/TED**: Débito imediato no remetente + dispatch do job `ProcessDocTedTransfer` com delay configurável. O crédito ao destinatário ocorre somente quando o worker processa o job, simulando a liquidação assíncrona real de transferências DOC/TED.

O tempo de delay é controlado pela variável `DOC_TED_DELAY_SECONDS` (padrão: `10` segundos). O valor é exposto publicamente via `GET /api/wallet-config` para que o frontend possa exibir a previsão de crédito ao usuário. A transação fica com status `pending` durante o período de espera e passa para `completed` após o processamento.

### ULID
Transações usam ULID como identificador público. São ordenáveis cronologicamente e não expõem o ID interno sequencial da tabela.

### Validação de Documentos
A regra `ValidDocument` valida CPF e CNPJ com algoritmo de dígitos verificadores completo (não apenas tamanho), rejeita sequências como `111.111.111-11` e formata a saída (`529.982.247-25`).

### Autenticação com Sanctum
Tokens gerados com `createToken()` são armazenados com hash no banco. O logout invalida apenas o token atual (`currentAccessToken()->delete()`).

### Testes
SQLite in-memory com `RefreshDatabase`. `ThrottleRequests` desabilitado nos testes. Guard Sanctum como padrão em `actingAs()`. Mocks com Mockery nas camadas de serviço.

---

## Testes

```bash
# Rodar a suite completa
docker compose exec app php artisan test

# Saída detalhada
docker compose exec app php artisan test --colors=always
```

**89 testes · 174 assertions — 100% passando**

| Suite | Arquivo | Casos |
|-------|---------|-------|
| Unit | `ValidDocumentTest` | 16 |
| Unit | `WalletServiceTest` | 6 |
| Feature | `AuthTest` | 15 |
| Feature | `TransactionTest` | 16 |
| Feature | `PixKeyTest` | 12 |
| Feature | `FavoriteAccountTest` | 9 |
| Feature | `PasswordResetTest` | 7 |
| Feature | `UserTest` | 8 |

---

## Variáveis de Ambiente

Referência: `api/.env.example`. Todos os valores já estão pré-configurados no `docker-compose.yml` — não é necessário criar um `.env` manualmente.

| Variável | Padrão (Docker) | Descrição |
|----------|----------------|-----------|
| `APP_ENV` | `local` | Ambiente da aplicação |
| `APP_KEY` | *(auto-gerado)* | Chave de criptografia |
| `DB_HOST` | `mysql` | Host do banco de dados |
| `DB_DATABASE` | `wallet_db` | Nome do banco |
| `DB_USERNAME` | `wallet_user` | Usuário MySQL |
| `DB_PASSWORD` | `wallet_secret` | Senha MySQL |
| `REDIS_HOST` | `redis` | Host Redis |
| `MAIL_HOST` | `mailpit` | Servidor SMTP |
| `FRONTEND_URL` | `http://localhost:9000` | URL do frontend (links de e-mail) |
| `QUEUE_CONNECTION` | `redis` | Driver de filas |
| `ACTIVITY_LOGGER_ENABLED` | `true` | Log de auditoria Spatie |
| `DOC_TED_DELAY_SECONDS` | `10` | Segundos entre o débito e o crédito nas transferências DOC/TED. Exposto via `GET /api/wallet-config`. |

---
