<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Rules\ValidDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalize the document to raw digits before validation so that:
     *  - ValidDocument rule receives digits
     *  - Rule::unique compares digits-only against what is stored in the DB
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('document')) {
            $this->merge([
                'document' => preg_replace('/\D/', '', (string) $this->input('document')),
            ]);
        }

        if ($this->has('phone')) {
            $this->merge([
                'phone' => preg_replace('/\D/', '', (string) $this->input('phone')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'name'                  => ['required', 'string', 'min:3', 'max:255'],
            'email'                 => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'document'              => ['required', 'string', new ValidDocument(), Rule::unique('users', 'document')],
            'phone'                 => ['nullable', 'string', 'regex:/^\d{10,11}$/'],
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'      => 'O nome é obrigatório.',
            'name.min'           => 'O nome deve ter ao menos 3 caracteres.',
            'email.required'     => 'O e-mail é obrigatório.',
            'email.email'        => 'Informe um e-mail válido.',
            'email.unique'       => 'Este e-mail já está cadastrado.',
            'document.required'  => 'O CPF ou CNPJ é obrigatório.',
            'document.unique'    => 'Este CPF/CNPJ já está cadastrado.',
            'phone.regex'        => 'O celular deve ter 10 ou 11 dígitos válidos.',
            'password.required'  => 'A senha é obrigatória.',
            'password.min'       => 'A senha deve ter ao menos 8 caracteres.',
            'password.confirmed' => 'As senhas não conferem.',
        ];
    }
}
