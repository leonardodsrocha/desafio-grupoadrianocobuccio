<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validates a Brazilian CPF (11 digits) or CNPJ (14 digits).
 * Accepts both raw-digit and formatted (000.000.000-00 / 00.000.000/0000-00) inputs.
 */
final class ValidDocument implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $digits = preg_replace('/\D/', '', (string) $value);

        match (strlen($digits)) {
            11 => $this->validateCpf($digits, $fail),
            14 => $this->validateCnpj($digits, $fail),
            default => $fail('O documento deve ser um CPF (11 dígitos) ou CNPJ (14 dígitos) válido.'),
        };
    }

    // ─── CPF ──────────────────────────────────────────────────────────────────

    private function validateCpf(string $d, Closure $fail): void
    {
        if (preg_match('/^(\d)\1{10}$/', $d)) {
            $fail('O CPF informado é inválido.');
            return;
        }

        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += (int) $d[$i] * (10 - $i);
        }
        $rem   = $sum % 11;
        $first = $rem < 2 ? 0 : 11 - $rem;

        if ((int) $d[9] !== $first) {
            $fail('O CPF informado é inválido.');
            return;
        }

        $sum = 0;
        for ($i = 0; $i < 10; $i++) {
            $sum += (int) $d[$i] * (11 - $i);
        }
        $rem    = $sum % 11;
        $second = $rem < 2 ? 0 : 11 - $rem;

        if ((int) $d[10] !== $second) {
            $fail('O CPF informado é inválido.');
        }
    }

    // ─── CNPJ ─────────────────────────────────────────────────────────────────

    private function validateCnpj(string $d, Closure $fail): void
    {
        if (preg_match('/^(\d)\1{13}$/', $d)) {
            $fail('O CNPJ informado é inválido.');
            return;
        }

        $weights1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $sum      = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $d[$i] * $weights1[$i];
        }
        $rem   = $sum % 11;
        $first = $rem < 2 ? 0 : 11 - $rem;

        if ((int) $d[12] !== $first) {
            $fail('O CNPJ informado é inválido.');
            return;
        }

        $weights2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $sum      = 0;
        for ($i = 0; $i < 13; $i++) {
            $sum += (int) $d[$i] * $weights2[$i];
        }
        $rem    = $sum % 11;
        $second = $rem < 2 ? 0 : 11 - $rem;

        if ((int) $d[13] !== $second) {
            $fail('O CNPJ informado é inválido.');
        }
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    /**
     * Format raw digits to 000.000.000-00 (CPF) or 00.000.000/0000-00 (CNPJ).
     */
    public static function format(string $value): string
    {
        $d = preg_replace('/\D/', '', $value);

        if (strlen($d) === 11) {
            return sprintf('%s.%s.%s-%s',
                substr($d, 0, 3),
                substr($d, 3, 3),
                substr($d, 6, 3),
                substr($d, 9, 2),
            );
        }

        if (strlen($d) === 14) {
            return sprintf('%s.%s.%s/%s-%s',
                substr($d, 0, 2),
                substr($d, 2, 3),
                substr($d, 5, 3),
                substr($d, 8, 4),
                substr($d, 12, 2),
            );
        }

        return $value;
    }

    /**
     * Returns 'cpf', 'cnpj', or 'unknown'.
     */
    public static function detect(string $value): string
    {
        $len = strlen(preg_replace('/\D/', '', $value));
        return match ($len) {
            11 => 'cpf',
            14 => 'cnpj',
            default => 'unknown',
        };
    }
}
