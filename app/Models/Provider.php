<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Постачальник комунальних послуг (провайдер).
 *
 * Зв'язки:
 *  - 1:M — постачальник має багато тарифів (tariffs);
 *  - 1:M — постачальник обслуговує багато особових рахунків (accounts).
 */
class Provider extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'edrpou',
        'bank_account',
        'address',
    ];

    /**
     * Тарифи постачальника (1:M).
     */
    public function tariffs(): HasMany
    {
        return $this->hasMany(Tariff::class);
    }

    /**
     * Особові рахунки, що обслуговуються постачальником (1:M).
     */
    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }
}
