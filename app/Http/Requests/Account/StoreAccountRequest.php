<?php

declare(strict_types=1);

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

class StoreAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'number' => ['required', 'string', 'max:32', 'unique:accounts,number'],
            'consumer_id' => ['required', 'integer', 'exists:consumers,id'],
            'provider_id' => ['required', 'integer', 'exists:providers,id'],
            'address' => ['required', 'string', 'max:255'],
            'status' => ['sometimes', 'string', 'in:active,suspended,closed'],
            'balance' => ['sometimes', 'numeric'],
            'tariffs' => ['sometimes', 'array'],
            'tariffs.*' => ['integer', 'exists:tariffs,id'],
        ];
    }
}
