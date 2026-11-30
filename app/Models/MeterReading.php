<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Показник лічильника за розрахунковий період.
 *
 * Зв'язки:
 *  - M:1 — показник належить лічильнику (meter).
 */
class MeterReading extends Model
{
    use HasFactory;

    protected $fillable = [
        'meter_id',
        'value',
        'reading_date',
        'period',
        'source',
    ];

    protected $casts = [
        'value' => 'float',
        'reading_date' => 'date',
    ];

    /**
     * Лічильник, якому належить показник (M:1).
     */
    public function meter(): BelongsTo
    {
        return $this->belongsTo(Meter::class);
    }
}
