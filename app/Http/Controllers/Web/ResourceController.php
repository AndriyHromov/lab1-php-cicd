<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ui\StoreEntityRequest;
use App\Http\Requests\Ui\UpdateEntityRequest;
use App\Services\UiEntityService;
use App\Support\UiEntityRegistry;
use App\Support\UiFormData;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Універсальний тонкий контролер SSR-інтерфейсу для решти сутностей.
 * Валідація — у FormRequest, бізнес-логіка — в UiEntityService.
 */
class ResourceController extends Controller
{
    public function __construct(
        private readonly UiEntityService $service,
    ) {}

    /** GET /ui/{entity} */
    public function index(): View
    {
        $entity = UiEntityRegistry::fromRoute();
        $definition = UiEntityRegistry::get($entity);
        $this->authorizeIfPolicy('viewAny', $definition['model']);

        return view('ui.index', [
            'entity' => $entity,
            'definition' => $definition,
            'items' => $this->service->paginate($definition),
        ]);
    }

    /** GET /ui/{entity}/create */
    public function create(): View
    {
        $entity = UiEntityRegistry::fromRoute();
        $definition = UiEntityRegistry::get($entity);
        $this->authorizeIfPolicy('create', $definition['model']);

        return view('ui.create', [
            'entity' => $entity,
            'definition' => $definition,
            'options' => UiFormData::options($definition),
            'values' => [],
            'selected' => [],
            'item' => null,
        ]);
    }

    /** POST /ui/{entity} */
    public function store(StoreEntityRequest $request): RedirectResponse
    {
        $entity = UiEntityRegistry::fromRoute();
        $definition = UiEntityRegistry::get($entity);
        $this->authorizeIfPolicy('create', $definition['model']);
        $this->service->create($definition, $request->validated(), $request->user());

        return redirect()->route("ui.{$entity}.index")
            ->with('success', 'Запис успішно створено!');
    }

    /** GET /ui/{entity}/{id} */
    public function show(string $id): View
    {
        $entity = UiEntityRegistry::fromRoute();
        $definition = UiEntityRegistry::get($entity);
        $item = $this->service->find($definition, $id);
        $this->authorizeIfPolicy('view', $item);

        return view('ui.show', compact('entity', 'definition', 'item'));
    }

    /** GET /ui/{entity}/{id}/edit */
    public function edit(string $id): View
    {
        $entity = UiEntityRegistry::fromRoute();
        $definition = UiEntityRegistry::get($entity);
        $item = $this->service->find($definition, $id);
        $this->authorizeIfPolicy('update', $item);

        return view('ui.edit', [
            'entity' => $entity,
            'definition' => $definition,
            'options' => UiFormData::options($definition),
            'values' => UiFormData::values($definition, $item),
            'selected' => UiFormData::selected($definition, $item),
            'item' => $item,
        ]);
    }

    /** PUT/PATCH /ui/{entity}/{id} */
    public function update(UpdateEntityRequest $request, string $id): RedirectResponse
    {
        $entity = UiEntityRegistry::fromRoute();
        $definition = UiEntityRegistry::get($entity);
        $item = $this->service->find($definition, $id);
        $this->authorizeIfPolicy('update', $item);
        $this->service->update($item, $definition, $request->validated());

        return redirect()->route("ui.{$entity}.index")
            ->with('success', 'Запис успішно оновлено!');
    }

    /** DELETE /ui/{entity}/{id} */
    public function destroy(string $id): RedirectResponse
    {
        $entity = UiEntityRegistry::fromRoute();
        $definition = UiEntityRegistry::get($entity);
        $item = $this->service->find($definition, $id);
        $this->authorizeIfPolicy('delete', $item);
        $this->service->delete($item);

        return redirect()->route("ui.{$entity}.index")
            ->with('success', 'Запис успішно видалено!');
    }

    /**
     * Перевірка політики лише для моделей, для яких вона зареєстрована.
     *
     * @param  Model|class-string<Model>  $target
     */
    private function authorizeIfPolicy(string $ability, Model|string $target): void
    {
        if (Gate::getPolicyFor($target) !== null) {
            $this->authorize($ability, $target);
        }
    }
}
