<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

/**
 * Політика доступу до головної сутності Invoice.
 *
 * Перегляд дозволено всім (публічний каталог), створення — будь-якому
 * автентифікованому користувачу, а редагування та видалення — лише
 * власнику запису (user_id). Один і той самий клас використовується
 * і Blade-інтерфейсом, і REST API.
 */
class InvoicePolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Invoice $invoice): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->id === $invoice->user_id;
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return $user->id === $invoice->user_id;
    }
}
