<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Діагностичний сценарій для перевірки інтеграції Sentry.
 * Доступний лише авторизованому користувачу й лише в локальному середовищі.
 */
class DiagnosticsController extends Controller
{
    public function triggerSentryException(): JsonResponse
    {
        if (! app()->isLocal()) {
            abort(404);
        }

        throw new RuntimeException('Тестовий виняток для перевірки інтеграції Sentry (ЛР №9)');
    }
}
