<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use OpenApi\Attributes as OA;

/**
 * Базовий контролер застосунку.
 *
 * AuthorizesRequests надає метод $this->authorize() для перевірки
 * політик як у вебконтролерах, так і в API-контролерах.
 *
 * Атрибути OpenAPI описують заголовок документації, сервер та схему
 * Bearer-автентифікації для кнопки Authorize у Swagger UI.
 */
#[OA\Info(
    version: '1.0.0',
    title: 'API Системи оплати комунальних послуг',
    description: 'Документація REST API лабораторної роботи №8: Sanctum, Policies, API Resources.'
)]
#[OA\Server(
    url: '/api/v1',
    description: 'Локальний сервер розробки'
)]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT'
)]
abstract class Controller
{
    use AuthorizesRequests;
}
