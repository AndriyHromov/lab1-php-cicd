<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Особовий рахунок споживача за конкретною послугою.
 *
 * Зв'язки:
 *  - M:1 — рахунок належить споживачу (consumer);
 *  - M:1 — рахунок обслуговується постачальником (provider);
 *  - 1:M — рахунок має багато нарахувань/рахунків-інвойсів (invoices);
 *  - 1:M — рахунок має багато лічильників (meters);
 *  - M:M — до рахунку підключено багато тарифів (tariffs)
 *    через проміжну таблицю account_tariff.
 */
class Account extends Model
{
    use HasFactory;

    protected $fillable = [
        'number',
        'consumer_id',
        'provider_id',
        'address',
        'status',
        'balance',
    ];

    protected $casts = [
        'balance' => 'float',
    ];

    /**
     * Споживач — власник рахунку (M:1).
     */
    public function consumer(): BelongsTo
    {
        return $this->belongsTo(Consumer::class);
    }

    /**
     * Постачальник послуги (M:1).
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    /**
     * Нарахування (рахунки-інвойси) за особовим рахунком (1:M).
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Лічильники, встановлені за рахунком (1:M).
     */
    public function meters(): HasMany
    {
        return $this->hasMany(Meter::class);
    }

    /**
     * Підключені тарифи (M:M).
     */
    public function tariffs(): BelongsToMany
    {
        return $this->belongsToMany(Tariff::class, 'account_tariff')->withTimestamps();
    }
}
