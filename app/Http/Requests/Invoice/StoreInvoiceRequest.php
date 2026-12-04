<?php

declare(strict_types=1);

namespace App\Http\Requests\Invoice;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Валідація створення рахунку, спільна для Web-й та API-контролерів.
 * Авторизація делегується InvoicePolicy у контролері.
 */
class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $accountId = $this->input('account_id');
        $unique = Rule::unique('invoices', 'period');

        if ($accountId !== null) {
            $unique->where(fn ($query) => $query->where('account_id', (int) $accountId));
        }

        return [
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'period' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/', $unique],
            'issued_at' => ['required', 'date_format:Y-m-d'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:issued_at'],
            'status' => ['sometimes', 'string', 'in:pending,paid,overdue'],
            'total' => ['sometimes', 'numeric', 'min:0'],
            'lines' => ['nullable', 'array'],
            'lines.*.tariff_id' => ['required', 'integer', 'exists:tariffs,id'],
            'lines.*.quantity' => ['required', 'numeric', 'min:0'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
            'lines.*.amount' => ['sometimes', 'numeric', 'min:0'],
        ];
    }
}
