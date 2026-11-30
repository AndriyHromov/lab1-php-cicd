<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Повідомлення користувачу системи.
 *
 * Зв'язки:
 *  - M:1 — повідомлення адресоване користувачу (user).
 */
class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'channel',
        'subject',
        'body',
        'sent_at',
        'is_read',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'is_read' => 'boolean',
    ];

    /**
     * Отримувач повідомлення (M:1).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
