<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Фільтр безпеки предметної галузі: операції створення рахунку дозволені
 * лише клієнтам білінгової системи, які передають ідентифікатор
 * у заголовку X-Billing-Client.
 */
class CheckBillingClient
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('post') && ! $request->hasHeader('X-Billing-Client')) {
            return response()->json([
                'status' => 'access_denied',
                'message' => 'Відхилено: відсутній обов’язковий заголовок X-Billing-Client.',
            ], 403);
        }

        $response = $next($request);

        $response->headers->set('X-Security-Policy', 'Enforced');

        return $response;
    }
}
