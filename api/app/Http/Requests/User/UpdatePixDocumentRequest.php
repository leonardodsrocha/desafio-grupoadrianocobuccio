<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

/**
 * PUT /api/user/pix-document
 * Enables the authenticated user's document (CPF/CNPJ) as a PIX key.
 * No body is required; the user's existing document is used.
 */
class UpdatePixDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }
}
