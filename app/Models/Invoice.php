<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Рахунок (нарахування) за комунальні послуги — головна сутність галузі.
 *
 * Зв'язки:
 *  - M:1 — рахунок належить особовому рахунку (account);
 *  - 1:M — рахунок складається з багатьох позицій (lines);
 *  - 1:M — рахунок закривається одним або кількома платежами (payments).
 */
class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'account_id',
        'user_id',
        'period',
        'issued_at',
        'due_date',
        'total',
        'status',
    ];

    protected $casts = [
        'issued_at' => 'date',
        'due_date' => 'date',
        'total' => 'float',
    ];

    /**
     * Особовий рахунок, за яким виставлено нарахування (M:1).
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * Власник рахунку (M:1). Використовується InvoicePolicy.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Позиції рахунку (1:M).
     */
    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class);
    }

    /**
     * Платежі за рахунком (1:M).
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
