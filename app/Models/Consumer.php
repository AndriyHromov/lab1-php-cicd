<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Споживач комунальних послуг.
 *
 * Зв'язки:
 *  - 1:1 — споживач пов'язаний з обліковим записом користувача (user);
 *  - 1:M — споживач має багато особових рахунків (accounts).
 */
class Consumer extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'phone',
        'passport',
        'address',
        'balance',
    ];

    protected $casts = [
        'balance' => 'float',
    ];

    /**
     * Обліковий запис користувача (1:1).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Особові рахунки споживача (1:M).
     */
    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }
}
