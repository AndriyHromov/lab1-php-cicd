<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Тариф на комунальну послугу.
 *
 * Зв'язки:
 *  - M:1 — тариф належить постачальнику (provider);
 *  - M:M — тариф застосовується до багатьох особових рахунків (accounts)
 *    через проміжну таблицю account_tariff;
 *  - 1:M — тариф використовується у багатьох позиціях рахунків (invoiceLines).
 */
class Tariff extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider_id',
        'name',
        'service_type',
        'price_per_unit',
        'unit',
        'effective_from',
        'is_active',
    ];

    protected $casts = [
        'price_per_unit' => 'float',
        'effective_from' => 'date',
        'is_active' => 'boolean',
    ];

    /**
     * Постачальник тарифу (M:1).
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    /**
     * Особові рахунки, до яких підключено тариф (M:M).
     */
    public function accounts(): BelongsToMany
    {
        return $this->belongsToMany(Account::class, 'account_tariff')->withTimestamps();
    }

    /**
     * Позиції рахунків, у яких застосовано тариф (1:M).
     */
    public function invoiceLines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class);
    }
}
