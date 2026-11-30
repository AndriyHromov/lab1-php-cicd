<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Лічильник обліку споживання.
 *
 * Зв'язки:
 *  - M:1 — лічильник встановлено за особовим рахунком (account);
 *  - 1:M — лічильник фіксує багато показників (readings).
 */
class Meter extends Model
{
    use HasFactory;

    protected $fillable = [
        'account_id',
        'serial_number',
        'type',
        'installed_at',
        'is_active',
    ];

    protected $casts = [
        'installed_at' => 'date',
        'is_active' => 'boolean',
    ];

    /**
     * Особовий рахунок, до якого належить лічильник (M:1).
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * Показники лічильника (1:M).
     */
    public function readings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }
}
