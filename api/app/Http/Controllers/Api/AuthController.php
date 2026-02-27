<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Domain\User\Repositories\UserRepositoryInterface;
use App\Events\UserRegistered;
use App\Exceptions\EmailNotVerifiedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Mail\PasswordChangedMail;
use App\Mail\PasswordResetMail;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $this->authService->register($request->validated());

        return response()->json([
            'message' => 'Conta criada com sucesso! Enviamos um e-mail de ativação para você. Verifique sua caixa de entrada e clique no link para ativar sua conta.',
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->login(
                $request->validated(),
                $request->ip() ?? '',
                $request->userAgent() ?? '',
            );
        } catch (EmailNotVerifiedException $e) {
            return response()->json([
                'message'            => $e->getMessage(),
                'email_not_verified' => true,
            ], 403);
        }

        return response()->json([
            'message' => 'Login realizado com sucesso.',
            'user'    => new UserResource($result['user']),
            'token'   => $result['token'],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return response()->json(['message' => 'Logout realizado com sucesso.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => new UserResource($request->user())]);
    }

    /**
     * GET /api/auth/check-document?document=...
     * Verifica se um CPF/CNPJ já está cadastrado. Retorna { available: bool }.
     */
    public function checkDocument(Request $request): JsonResponse
    {
        $raw = trim((string) $request->query('document', ''));

        if ($raw === '') {
            return response()->json(['available' => false]);
        }

        $digits = preg_replace('/\D/', '', $raw);

        if (!in_array(strlen($digits), [11, 14], true)) {
            return response()->json(['available' => false, 'message' => 'Documento inválido.']);
        }

        $exists = User::where('document', $digits)->exists();

        return response()->json(['available' => !$exists]);
    }

    /**
     * GET /api/auth/verify-email/{id}/{hash}  (URL assinada)
     * Marca o e-mail como verificado e redireciona ao frontend.
     */
    public function verifyEmail(Request $request, int $id, string $hash): \Illuminate\Http\RedirectResponse
    {
        $user = User::findOrFail($id);

        if (!hash_equals(sha1($user->email), $hash)) {
            return redirect(config('app.frontend_url') . '/?email_error=invalid_link');
        }

        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return redirect(config('app.frontend_url') . '/?email_verified=1');
    }

    /**
     * POST /api/auth/resend-verification  (autenticado)
     * Reenvia o e-mail de ativação para contas ainda não verificadas.
     */
    public function resendVerification(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'E-mail já verificado.'], 422);
        }

        UserRegistered::dispatch($user);

        return response()->json(['message' => 'E-mail de ativação reenviado.']);
    }

    /**
     * POST /api/auth/resend-verification-public  (público)
     * Permite reenvio do link de ativação informando apenas o e-mail.
     */
    public function resendVerificationPublic(Request $request): JsonResponse
    {
        $request->validate(['email' => 'required|email']);

        // Mesma resposta independentemente de o e-mail existir (evita enumeração de usuários).
        $user = User::where('email', $request->input('email'))->first();
        if ($user && !$user->hasVerifiedEmail()) {
            UserRegistered::dispatch($user);
        }

        return response()->json([
            'message' => 'Se houver uma conta não ativada com esse e-mail, um novo link de ativação será enviado.',
        ]);
    }

    /**
     * POST /api/auth/forgot-password  (público)
     * Valida e-mail + documento e envia o link de redefinição de senha.
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email'    => 'required|email',
            'document' => 'required|string',
        ]);

        $email    = $request->input('email');
        $document = preg_replace('/\D/', '', (string) $request->input('document'));

        $user = User::where('email', $email)->first();

        // Valida e-mail + documento juntos; não revela qual dos dois falhou.
        if ($user && $user->document === $document) {
            $token    = Password::broker()->createToken($user);
            $resetUrl = config('app.frontend_url')
                . '/reset-password?token=' . $token
                . '&email=' . urlencode($email);

            Mail::to($user->email)->queue(new PasswordResetMail($user, $resetUrl));
        }

        return response()->json([
            'message' => 'Se as informações estiverem corretas, você receberá um e-mail com o link para redefinir sua senha.',
        ]);
    }

    /**
     * POST /api/auth/reset-password  (público)
     * Consome o token e atualiza a senha do usuário.
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email'                 => 'required|email',
            'token'                 => 'required|string',
            'password'              => 'required|string|min:8|confirmed',
        ]);

        $resetUser = null;

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) use (&$resetUser) {
                $user->password = Hash::make($password);
                $user->save();

                // Invalida todas as sessões ativas do usuário.
                $user->tokens()->delete();

                $resetUser = $user;
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            if ($resetUser) {
                Mail::to($resetUser->email)->queue(new PasswordChangedMail($resetUser));
            }

            return response()->json(['message' => 'Senha redefinida com sucesso! Você já pode fazer login.']);
        }

        $errorMessage = match ($status) {
            Password::INVALID_TOKEN => 'O link de redefinição é inválido ou já foi usado.',
            Password::INVALID_USER  => 'Não foi possível redefinir a senha.',
            default                 => 'O link de redefinição expirou. Solicite um novo.',
        };

        return response()->json(['message' => $errorMessage], 422);
    }
}