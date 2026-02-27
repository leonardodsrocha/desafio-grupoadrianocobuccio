<?php

declare(strict_types=1);

namespace Tests\Unit\Rules;

use App\Rules\ValidDocument;
use Tests\TestCase;

class ValidDocumentTest extends TestCase
{
    private function runRule(string $value): bool
    {
        $failed = false;
        $rule   = new ValidDocument();
        $rule->validate('document', $value, function () use (&$failed) {
            $failed = true;
        });

        return !$failed;
    }

    // ─── CPF ──────────────────────────────────────────────────────────────────

    public function test_valid_cpf_passes(): void
    {
        $this->assertTrue($this->runRule('52998224725'));
    }

    public function test_valid_formatted_cpf_passes(): void
    {
        $this->assertTrue($this->runRule('529.982.247-25'));
    }

    public function test_cpf_with_all_same_digits_fails(): void
    {
        foreach (['00000000000', '11111111111', '99999999999'] as $cpf) {
            $this->assertFalse($this->runRule($cpf), "CPF com dígitos iguais deve ser inválido: {$cpf}");
        }
    }

    public function test_cpf_with_wrong_check_digit_fails(): void
    {
        // Último dígito alterado de 5 para 6
        $this->assertFalse($this->runRule('52998224726'));
    }

    public function test_cpf_with_wrong_first_check_digit_fails(): void
    {
        // Penúltimo dígito alterado de 2 para 3
        $this->assertFalse($this->runRule('52998224735'));
    }

    // ─── CNPJ ─────────────────────────────────────────────────────────────────

    public function test_valid_cnpj_passes(): void
    {
        $this->assertTrue($this->runRule('11222333000181'));
    }

    public function test_valid_formatted_cnpj_passes(): void
    {
        $this->assertTrue($this->runRule('11.222.333/0001-81'));
    }

    public function test_cnpj_with_all_same_digits_fails(): void
    {
        $this->assertFalse($this->runRule('11111111111111'));
    }

    public function test_cnpj_with_wrong_check_digit_fails(): void
    {
        // Último dígito alterado de 1 para 2
        $this->assertFalse($this->runRule('11222333000182'));
    }

    // ─── Comprimento inválido ─────────────────────────────────────────────────

    public function test_value_with_invalid_length_fails(): void
    {
        $this->assertFalse($this->runRule('123456789'));
        $this->assertFalse($this->runRule('123456789012345'));
    }

    public function test_empty_value_fails(): void
    {
        $this->assertFalse($this->runRule(''));
    }

    // ─── Helpers estáticos ────────────────────────────────────────────────────

    public function test_format_cpf(): void
    {
        $this->assertSame('529.982.247-25', ValidDocument::format('52998224725'));
    }

    public function test_format_cnpj(): void
    {
        $this->assertSame('11.222.333/0001-81', ValidDocument::format('11222333000181'));
    }

    public function test_detect_returns_cpf(): void
    {
        $this->assertSame('cpf', ValidDocument::detect('52998224725'));
    }

    public function test_detect_returns_cnpj(): void
    {
        $this->assertSame('cnpj', ValidDocument::detect('11222333000181'));
    }

    public function test_detect_returns_unknown_for_invalid_length(): void
    {
        $this->assertSame('unknown', ValidDocument::detect('12345'));
    }
}
