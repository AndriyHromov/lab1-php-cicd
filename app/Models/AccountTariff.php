<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Запис проміжної таблиці зв'язку M:M «рахунок — тариф».
 *
 * Модель використовується лише для CRUD-представлення pivot-таблиці;
 * basic зв'язок Account::tariffs() і надалі синхронізується через sync().
 */
class AccountTariff extends Model
{
    use HasFactory;

    protected $table = 'account_tariff';

    protected $fillable = [
        'account_id',
        'tariff_id',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function tariff(): BelongsTo
    {
        return $this->belongsTo(Tariff::class);
    }
}
