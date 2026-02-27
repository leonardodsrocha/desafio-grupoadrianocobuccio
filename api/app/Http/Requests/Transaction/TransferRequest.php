<?php

declare(strict_types=1);

namespace App\Http\Requests\Transaction;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'transfer_type'     => ['required', Rule::in(['doc_ted', 'pix'])],
            'recipient_account' => [
                'required_if:transfer_type,doc_ted',
                'nullable',
                'string',
                'regex:/^\d{6}-\d$/',
            ],
            'recipient_pix_key' => [
                'required_if:transfer_type,pix',
                'nullable',
                'string',
                'max:255',
            ],
            'amount'            => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'description'       => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'transfer_type.required'            => 'O tipo de transferência é obrigatório.',
            'transfer_type.in'                  => 'Tipo de transferência inválido. Use "doc_ted" ou "pix".',
            'recipient_account.required_if'     => 'O número da conta é obrigatório para transferências DOC/TED.',
            'recipient_account.regex'           => 'Formato inválido. Use o formato xxxxxx-x.',
            'recipient_pix_key.required_if'     => 'A chave PIX é obrigatória para transferências via PIX.',
            'amount.required'                   => 'O valor é obrigatório.',
            'amount.numeric'                    => 'O valor deve ser numérico.',
            'amount.min'                        => 'O valor mínimo para transferência é R$ 0,01.',
            'amount.max'                        => 'O valor máximo por operação é R$ 999.999,99.',
        ];
    }
}
