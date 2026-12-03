<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

/**
 * REST API головної сутності Invoice.
 *
 * Читання доступне всім, зміна даних — лише автентифікованим
 * користувачам із чинним Bearer-токеном. Перед update/destroy
 * викликається InvoicePolicy через $this->authorize().
 */
class InvoiceApiController extends Controller
{
    /** @var list<string> */
    private const RELATIONS = [
        'account.consumer.user',
        'lines.tariff',
        'payments',
    ];

    #[OA\Get(
        path: '/invoices',
        summary: 'Отримати список рахунків із пагінацією',
        tags: ['Invoices'],
        responses: [
            new OA\Response(response: 200, description: 'Успішне отримання списку'),
        ]
    )]
    public function index(): AnonymousResourceCollection
    {
        $invoices = Invoice::query()
            ->with(self::RELATIONS)
            ->latest('id')
            ->paginate(10);

        return InvoiceResource::collection($invoices);
    }

    #[OA\Get(
        path: '/invoices/{invoice}',
        summary: 'Отримати один рахунок із пов’язаними сутностями',
        tags: ['Invoices'],
        parameters: [
            new OA\Parameter(name: 'invoice', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Рахунок знайдено'),
            new OA\Response(response: 404, description: 'Рахунок не знайдено'),
        ]
    )]
    public function show(Invoice $invoice): InvoiceResource
    {
        $invoice->load(self::RELATIONS);

        return new InvoiceResource($invoice);
    }

    #[OA\Post(
        path: '/invoices',
        summary: 'Створити новий рахунок',
        security: [['bearerAuth' => []]],
        tags: ['Invoices'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['account_id', 'period', 'issued_at', 'due_date', 'total', 'status'],
                properties: [
                    new OA\Property(property: 'account_id', type: 'integer', example: 1),
                    new OA\Property(property: 'period', type: 'string', example: '2026-12'),
                    new OA\Property(property: 'issued_at', type: 'string', format: 'date', example: '2026-12-01'),
                    new OA\Property(property: 'due_date', type: 'string', format: 'date', example: '2026-12-20'),
                    new OA\Property(property: 'total', type: 'number', format: 'float', example: 486.35),
                    new OA\Property(property: 'status', type: 'string', enum: ['pending', 'paid', 'overdue'], example: 'pending'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Рахунок успішно створено'),
            new OA\Response(response: 401, description: 'Неавторизований доступ (відсутній токен)'),
            new OA\Response(response: 422, description: 'Помилка валідації вхідних даних'),
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->rules($request));
        $validated['user_id'] = $request->user()->id;

        $invoice = Invoice::create($validated);
        $invoice->load(self::RELATIONS);

        return (new InvoiceResource($invoice))->response()->setStatusCode(201);
    }

    #[OA\Put(
        path: '/invoices/{invoice}',
        summary: 'Оновити рахунок (лише власник)',
        security: [['bearerAuth' => []]],
        tags: ['Invoices'],
        parameters: [
            new OA\Parameter(name: 'invoice', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['account_id', 'period', 'issued_at', 'due_date', 'total', 'status'],
                properties: [
                    new OA\Property(property: 'account_id', type: 'integer', example: 1),
                    new OA\Property(property: 'period', type: 'string', example: '2026-12'),
                    new OA\Property(property: 'issued_at', type: 'string', format: 'date', example: '2026-12-01'),
                    new OA\Property(property: 'due_date', type: 'string', format: 'date', example: '2026-12-20'),
                    new OA\Property(property: 'total', type: 'number', format: 'float', example: 512.40),
                    new OA\Property(property: 'status', type: 'string', enum: ['pending', 'paid', 'overdue'], example: 'paid'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Рахунок оновлено'),
            new OA\Response(response: 401, description: 'Неавторизований доступ'),
            new OA\Response(response: 403, description: 'Заборонено: запис належить іншому користувачу'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function update(Request $request, Invoice $invoice): InvoiceResource
    {
        $this->authorize('update', $invoice);

        $validated = $request->validate($this->rules($request, $invoice));
        $invoice->update($validated);
        $invoice->load(self::RELATIONS);

        return new InvoiceResource($invoice);
    }

    #[OA\Delete(
        path: '/invoices/{invoice}',
        summary: 'Видалити рахунок (лише власник)',
        security: [['bearerAuth' => []]],
        tags: ['Invoices'],
        parameters: [
            new OA\Parameter(name: 'invoice', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Рахунок видалено'),
            new OA\Response(response: 401, description: 'Неавторизований доступ'),
            new OA\Response(response: 403, description: 'Заборонено: запис належить іншому користувачу'),
        ]
    )]
    public function destroy(Invoice $invoice): JsonResponse
    {
        $this->authorize('delete', $invoice);
        $invoice->delete();

        return response()->json(['message' => 'Рахунок успішно видалено.']);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(Request $request, ?Invoice $invoice = null): array
    {
        $unique = Rule::unique('invoices', 'period')
            ->where(fn ($query) => $query->where('account_id', $request->input('account_id')));

        if ($invoice !== null) {
            $unique->ignore($invoice->getKey());
        }

        return [
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'period' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/', $unique],
            'issued_at' => ['required', 'date_format:Y-m-d'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:issued_at'],
            'total' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'string', 'in:pending,paid,overdue'],
        ];
    }
}
