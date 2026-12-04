<?php

declare(strict_types=1);

namespace App\Http\Requests\Invoice;

/**
 * Web-форма рахунку вимагає явного заповнення суми та стану.
 * Решта правил успадковується від спільного StoreInvoiceRequest.
 */
class StoreInvoiceWebRequest extends StoreInvoiceRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['total'] = ['required', 'numeric', 'min:0'];
        $rules['status'] = ['required', 'string', 'in:pending,paid,overdue'];

        return $rules;
    }
}
