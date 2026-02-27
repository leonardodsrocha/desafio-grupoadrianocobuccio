<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePixKeyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'pix_phone' => [
                'required',
                'string',
                'max:30',
                Rule::unique('users', 'pix_phone')->ignore($userId),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (!preg_match('/^\+?[\d\s\-\(\)]{8,20}$/', $value)) {
                        $fail('O número de telefone informado não é válido.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'pix_phone.required' => 'O número de telefone é obrigatório.',
            'pix_phone.max'      => 'O número de telefone deve ter no máximo 30 caracteres.',
            'pix_phone.unique'   => 'Este número já está cadastrado como chave PIX por outro usuário.',
        ];
    }
}
