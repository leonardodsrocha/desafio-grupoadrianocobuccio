<?php

declare(strict_types=1);

namespace App\Http\Requests\FavoriteAccount;

use Illuminate\Foundation\Http\FormRequest;

class StoreFavoriteAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'favorite_user_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'favorite_user_id.required' => 'O ID do usuário a favoritar é obrigatório.',
            'favorite_user_id.integer'  => 'O ID do usuário deve ser um número inteiro.',
            'favorite_user_id.exists'   => 'O usuário informado não existe.',
        ];
    }
}
