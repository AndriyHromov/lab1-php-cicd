<?php

declare(strict_types=1);

namespace App\Http\Requests\Account;

use App\Models\Account;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $routeAccount = $this->route('account');
        $accountId = $routeAccount instanceof Account ? $routeAccount->getKey() : $routeAccount;

        return [
            'number' => ['sometimes', 'string', 'max:32', Rule::unique('accounts', 'number')->ignore($accountId)],
            'address' => ['sometimes', 'string', 'max:255'],
            'status' => ['sometimes', 'string', 'in:active,suspended,closed'],
            'balance' => ['sometimes', 'numeric'],
            'tariffs' => ['sometimes', 'array'],
            'tariffs.*' => ['integer', 'exists:tariffs,id'],
        ];
    }
}
