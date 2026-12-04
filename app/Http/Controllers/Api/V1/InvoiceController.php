<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\StoreInvoiceRequest;
use App\Http\Requests\Invoice\UpdateInvoiceRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

/**
 * REST API v1 головної сутності Invoice.
 *
 * Контролер надтонкий: FormRequest перевіряє дані, Policy — права,
 * спільний InvoiceService виконує бізнес-логіку (DRY з Web-контролером).
 */
class InvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoiceService,
    ) {}

    #[OA\Get(
        path: '/invoices',
        summary: 'Отримати список рахунків із пагінацією',
        tags: ['Invoices'],
        responses: [new OA\Response(response: 200, description: 'Успішне отримання списку')]
    )]
    public function index(): AnonymousResourceCollection
    {
        return InvoiceResource::collection($this->invoiceService->getPaginatedList());
    }

    #[OA\Get(
        path: '/invoices/{invoice}',
        summary: 'Отримати один рахунок із пов’язаними сутностями',
        tags: ['Invoices'],
        parameters: [new OA\Parameter(name: 'invoice', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Рахунок знайдено'),
            new OA\Response(response: 404, description: 'Рахунок не знайдено'),
        ]
    )]
    public function show(Invoice $invoice): InvoiceResource
    {
        return new InvoiceResource($invoice->load(InvoiceService::RELATIONS));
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
            new OA\Response(response: 401, description: 'Неавторизований доступ'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        $this->authorize('create', Invoice::class);

        $invoice = $this->invoiceService->createInvoice($request->validated(), $request->user());

        return (new InvoiceResource($invoice))->response()->setStatusCode(201);
    }

    #[OA\Put(
        path: '/invoices/{invoice}',
        summary: 'Оновити рахунок (лише власник)',
        security: [['bearerAuth' => []]],
        tags: ['Invoices'],
        parameters: [new OA\Parameter(name: 'invoice', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Рахунок оновлено'),
            new OA\Response(response: 403, description: 'Заборонено: запис належить іншому користувачу'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function update(UpdateInvoiceRequest $request, Invoice $invoice): InvoiceResource
    {
        $this->authorize('update', $invoice);

        return new InvoiceResource($this->invoiceService->updateInvoice($invoice, $request->validated()));
    }

    #[OA\Delete(
        path: '/invoices/{invoice}',
        summary: 'Видалити рахунок (лише власник)',
        security: [['bearerAuth' => []]],
        tags: ['Invoices'],
        parameters: [new OA\Parameter(name: 'invoice', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Рахунок видалено'),
            new OA\Response(response: 403, description: 'Заборонено'),
        ]
    )]
    public function destroy(Invoice $invoice): JsonResponse
    {
        $this->authorize('delete', $invoice);
        $this->invoiceService->deleteInvoice($invoice);

        return response()->json(['message' => 'Рахунок успішно видалено.']);
    }
}
