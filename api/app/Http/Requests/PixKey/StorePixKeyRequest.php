<?php

declare(strict_types=1);

namespace App\Http\Requests\PixKey;

use App\Domain\PixKey\Enums\PixKeyType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePixKeyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Normaliza a chave de telefone para apenas dígitos.
        if ($this->input('type') === PixKeyType::PHONE->value) {
            $this->merge(['key' => preg_replace('/\D/', '', (string) $this->input('key', ''))]);
        }
    }

    public function rules(): array
    {
        $type = $this->input('type');

        $keyRules = ['required', 'string'];

        if ($type === PixKeyType::PHONE->value) {
            // Celular brasileiro: 10 ou 11 dígitos.
            $keyRules[] = 'regex:/^\d{10,11}$/';
        }

        return [
            'type' => ['required', 'string', Rule::in([PixKeyType::PHONE->value])],
            'key'  => $keyRules,
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'O tipo da chave Pix é obrigatório.',
            'type.in'       => 'Tipo de chave Pix inválido. Use "phone" ou "document".',
            'key.required'  => 'A chave Pix é obrigatória.',
            'key.regex'     => 'O número de celular deve ter 10 ou 11 dígitos.',
        ];
    }
}
