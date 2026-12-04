<?php

declare(strict_types=1);

namespace App\Http\Requests\Invoice;

/**
 * Legacy JSON API (/invoices) вимагає хоча б однієї позиції рахунку.
 */
class StoreInvoiceJsonRequest extends StoreInvoiceRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['lines'] = ['required', 'array', 'min:1'];

        return $rules;
    }
}
