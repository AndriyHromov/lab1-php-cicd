<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\StoreInvoiceWebRequest;
use App\Http\Requests\Invoice\UpdateInvoiceRequest;
use App\Models\Invoice;
use App\Services\InvoiceService;
use App\Support\UiEntityRegistry;
use App\Support\UiFormData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Тонкий Blade-контролер головної сутності.
 *
 * Відповідає лише за HTTP: перевірку Policy, виклик спільного InvoiceService
 * і повернення view/redirect. Уся бізнес-логіка — у сервісі, який однаково
 * використовується і REST API.
 */
class InvoiceController extends Controller
{
    private const ENTITY = 'invoices';

    public function __construct(
        private readonly InvoiceService $invoiceService,
    ) {}

    public function index(): View
    {
        $this->authorize('viewAny', Invoice::class);

        return view('ui.index', [
            'entity' => self::ENTITY,
            'definition' => UiEntityRegistry::get(self::ENTITY),
            'items' => $this->invoiceService->getPaginatedList(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Invoice::class);
        $definition = UiEntityRegistry::get(self::ENTITY);

        return view('ui.create', [
            'entity' => self::ENTITY,
            'definition' => $definition,
            'options' => UiFormData::options($definition),
            'values' => [],
            'selected' => [],
            'item' => null,
        ]);
    }

    public function store(StoreInvoiceWebRequest $request): RedirectResponse
    {
        $this->authorize('create', Invoice::class);
        $this->invoiceService->createInvoice($request->validated(), $request->user());

        return redirect()->route('ui.invoices.index')
            ->with('success', 'Запис успішно створено!');
    }

    public function show(Invoice $invoice): View
    {
        $this->authorize('view', $invoice);

        return view('ui.show', [
            'entity' => self::ENTITY,
            'definition' => UiEntityRegistry::get(self::ENTITY),
            'item' => $invoice->load(InvoiceService::RELATIONS),
        ]);
    }

    public function edit(Invoice $invoice): View
    {
        $this->authorize('update', $invoice);
        $definition = UiEntityRegistry::get(self::ENTITY);

        return view('ui.edit', [
            'entity' => self::ENTITY,
            'definition' => $definition,
            'options' => UiFormData::options($definition),
            'values' => UiFormData::values($definition, $invoice),
            'selected' => UiFormData::selected($definition, $invoice),
            'item' => $invoice,
        ]);
    }

    public function update(UpdateInvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('update', $invoice);
        $this->invoiceService->updateInvoice($invoice, $request->validated());

        return redirect()->route('ui.invoices.index')
            ->with('success', 'Запис успішно оновлено!');
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        $this->authorize('delete', $invoice);
        $this->invoiceService->deleteInvoice($invoice);

        return redirect()->route('ui.invoices.index')
            ->with('success', 'Запис успішно видалено!');
    }
}
