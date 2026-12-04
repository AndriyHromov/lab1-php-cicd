<?php

declare(strict_types=1);

namespace App\Http\Requests\Invoice;

use App\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Валідація оновлення рахунку для Web та API. Унікальність періоду
 * перевіряється в межах особового рахунку з урахуванням поточного ID.
 */
class UpdateInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $routeInvoice = $this->route('invoice');
        $invoiceId = $routeInvoice instanceof Invoice ? $routeInvoice->getKey() : $routeInvoice;
        $accountId = $this->input('account_id');

        $unique = Rule::unique('invoices', 'period')->ignore($invoiceId);

        if ($accountId !== null) {
            $unique->where(fn ($query) => $query->where('account_id', (int) $accountId));
        }

        return [
            'account_id' => ['sometimes', 'integer', 'exists:accounts,id'],
            'period' => ['sometimes', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/', $unique],
            'issued_at' => ['sometimes', 'date_format:Y-m-d'],
            'due_date' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:issued_at'],
            'status' => ['sometimes', 'string', 'in:pending,paid,overdue'],
            'total' => ['sometimes', 'numeric', 'min:0'],
        ];
    }
}
