<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ui;

use App\Http\Controllers\Controller;
use App\Support\UiEntityRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Універсальний ресурсний контролер SSR-інтерфейсу.
 *
 * Повертає Blade-представлення замість JSON, використовує Eager Loading
 * (`with`) для зв'язків 1:M/M:M, після збереження виконує
 * `redirect()->route(...)->with('success', ...)`.
 */
class ResourceController extends Controller
{
    /** GET /ui/{entity} */
    public function index(string $entity): View
    {
        $definition = UiEntityRegistry::get($entity);
        $modelClass = $definition['model'];
        $this->authorizeIfPolicy('viewAny', $modelClass);

        $items = $modelClass::query()
            ->with($definition['with'] ?? [])
            ->orderBy($definition['orderBy'] ?? 'id')
            ->paginate(10);

        return view('ui.index', compact('entity', 'definition', 'items'));
    }

    /** GET /ui/{entity}/create */
    public function create(string $entity): View
    {
        $definition = UiEntityRegistry::get($entity);
        $this->authorizeIfPolicy('create', $definition['model']);

        return view('ui.create', [
            'entity' => $entity,
            'definition' => $definition,
            'options' => $this->options($definition),
            'values' => [],
            'selected' => [],
            'item' => null,
        ]);
    }

    /** POST /ui/{entity} */
    public function store(Request $request, string $entity): RedirectResponse
    {
        $definition = UiEntityRegistry::get($entity);
        $modelClass = $definition['model'];
        $this->authorizeIfPolicy('create', $modelClass);
        $validated = $request->validate($this->rules($definition));
        $attributes = $this->attributes($request, $definition);

        // Для головної сутності Invoice власником стає поточний користувач
        // (поле user_id не є полем форми, тому його не можна підмінити).
        if (Auth::check()
            && ! array_key_exists('user_id', $definition['fields'])
            && Schema::hasColumn((new $modelClass)->getTable(), 'user_id')) {
            $attributes['user_id'] = Auth::id();
        }

        DB::transaction(function () use ($definition, $modelClass, $attributes, $validated): void {
            /** @var Model $item */
            $item = $modelClass::create($attributes);
            $this->syncPivot($item, $definition, $validated);
        });

        return redirect()->route("ui.{$entity}.index")
            ->with('success', 'Запис успішно створено!');
    }

    /** GET /ui/{entity}/{id} */
    public function show(string $id, string $entity): View
    {
        $definition = UiEntityRegistry::get($entity);
        $modelClass = $definition['model'];

        /** @var Model $item */
        $item = $modelClass::query()->with($definition['with'] ?? [])->findOrFail((int) $id);
        $this->authorizeIfPolicy('view', $item);

        return view('ui.show', compact('entity', 'definition', 'item'));
    }

    /** GET /ui/{entity}/{id}/edit */
    public function edit(string $id, string $entity): View
    {
        $definition = UiEntityRegistry::get($entity);
        $modelClass = $definition['model'];

        /** @var Model $item */
        $item = $modelClass::query()->with($definition['with'] ?? [])->findOrFail((int) $id);
        $this->authorizeIfPolicy('update', $item);

        return view('ui.edit', [
            'entity' => $entity,
            'definition' => $definition,
            'options' => $this->options($definition),
            'values' => $this->values($definition, $item),
            'selected' => $this->selected($definition, $item),
            'item' => $item,
        ]);
    }

    /** PUT/PATCH /ui/{entity}/{id} */
    public function update(Request $request, string $id, string $entity): RedirectResponse
    {
        $definition = UiEntityRegistry::get($entity);
        $modelClass = $definition['model'];

        /** @var Model $item */
        $item = $modelClass::query()->findOrFail((int) $id);
        $this->authorizeIfPolicy('update', $item);

        $validated = $request->validate($this->rules($definition, $item));
        $attributes = $this->attributes($request, $definition, $item);

        DB::transaction(function () use ($item, $definition, $attributes, $validated): void {
            if ($attributes !== []) {
                $item->update($attributes);
            }

            $this->syncPivot($item, $definition, $validated);
        });

        return redirect()->route("ui.{$entity}.index")
            ->with('success', 'Запис успішно оновлено!');
    }

    /** DELETE /ui/{entity}/{id} */
    public function destroy(string $id, string $entity): RedirectResponse
    {
        $definition = UiEntityRegistry::get($entity);
        $modelClass = $definition['model'];

        /** @var Model $item */
        $item = $modelClass::query()->findOrFail((int) $id);
        $this->authorizeIfPolicy('delete', $item);
        $item->delete();

        return redirect()->route("ui.{$entity}.index")
            ->with('success', 'Запис успішно видалено!');
    }

    /**
     * Виконує перевірку політики лише для моделей, для яких вона зареєстрована.
     *
     * Універсальний контролер обслуговує всі сутності, тому для моделей без
     * Policy (наприклад, Provider чи Tariff) авторизація не застосовується,
     * а для Invoice — застосовується InvoicePolicy.
     *
     * @param  Model|class-string<Model>  $target
     */
    private function authorizeIfPolicy(string $ability, Model|string $target): void
    {
        if (Gate::getPolicyFor($target) !== null) {
            $this->authorize($ability, $target);
        }
    }

    /**
     * Правила валідації для всіх полів форми. Для унікальних значень
     * при редагуванні застосовуємо ignore($item->id), щоб власне значення
     * не блокувало збереження.
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, array<int, mixed>>
     */
    private function rules(array $definition, ?Model $item = null): array
    {
        $rules = [];

        foreach ($definition['fields'] as $name => $field) {
            $fieldRules = $field['rulesUpdate'] ?? $field['rules'] ?? [];

            if (isset($field['rulesItem'])) {
                $rules[$name] = $fieldRules;
                $rules[$name.'.*'] = $field['rulesItem'];

                continue;
            }

            if (isset($field['unique'])) {
                [$table, $column] = array_pad(explode(',', (string) $field['unique']), 2, $name);
                $unique = Rule::unique($table, $column);

                if (isset($field['uniqueScope'])) {
                    $scopeColumn = (string) $field['uniqueScope'];
                    $scopeValue = request()->input($scopeColumn, $item?->{$scopeColumn});
                    $unique->where(fn ($query) => $query->where($scopeColumn, $scopeValue));
                }

                if ($item !== null) {
                    $unique->ignore($item->getKey());
                }

                $fieldRules[] = $unique;
            }

            $rules[$name] = $fieldRules;
        }

        return $rules;
    }

    /**
     * Підготовка значень полів для моделі. Пароль хешуємо, прапоці
     * присвоюємо bool, а M:M-поля синхронізуємо окремо через pivot.
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>
     */
    private function attributes(Request $request, array $definition, ?Model $item = null): array
    {
        $attributes = [];

        foreach ($definition['fields'] as $name => $field) {
            $type = $field['type'];

            if ($type === 'checkboxes') {
                continue;
            }

            if ($type === 'checkbox') {
                $attributes[$name] = $request->boolean($name);

                continue;
            }

            if (! $request->exists($name) && $item !== null && str_starts_with((string) ($field['rules'][0] ?? ''), 'nullable')) {
                continue;
            }

            if (! $request->exists($name) && $item === null && str_starts_with((string) ($field['rules'][0] ?? ''), 'nullable')) {
                continue;
            }

            $value = $request->input($name);

            if ($value === '' && $item === null && str_starts_with((string) ($field['rules'][0] ?? ''), 'nullable')) {
                continue;
            }

            if ($type === 'password' && $value !== null && $value !== '') {
                $value = Hash::make($value);
            } elseif ($type === 'password') {
                continue;
            }

            $attributes[$name] = $value;
        }

        return $attributes;
    }

    /**
     * Синхронізація зв'язку M:M (на прикладі Account -> Tariffs).
     *
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $validated
     */
    private function syncPivot(Model $item, array $definition, array $validated): void
    {
        foreach ($definition['fields'] as $name => $field) {
            if (isset($field['pivot']) && method_exists($item, $field['pivot'])) {
                $item->{$field['pivot']}()->sync($validated[$name] ?? []);
            }
        }
    }

    /**
     * Довідники для <select> та груп чекбоксів (Eager Loading зв'язків).
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, array<int, array{id: int, label: string}>>
     */
    private function options(array $definition): array
    {
        $options = [];

        foreach ($definition['fields'] as $name => $field) {
            if (isset($field['static'])) {
                $options[$name] = collect($field['static'])
                    ->map(fn ($label, $id) => ['id' => $id, 'label' => $label])
                    ->values()
                    ->all();

                continue;
            }

            $spec = $field['options'] ?? null;

            if ($spec === null) {
                continue;
            }

            $modelClass = $spec['model'];
            $labelField = $spec['label'] ?? 'name';

            $options[$name] = $modelClass::query()
                ->with($spec['with'] ?? [])
                ->orderBy($spec['orderBy'] ?? $labelField)
                ->get()
                ->map(fn (Model $option) => [
                    'id' => $option->getKey(),
                    'label' => (string) (data_get($option, $labelField) ?? '#'.$option->getKey()),
                ])
                ->all();
        }

        return $options;
    }

    /**
     * Поточні значення полів для форми редагування.
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>
     */
    private function values(array $definition, Model $item): array
    {
        $values = [];

        foreach ($definition['fields'] as $name => $field) {
            if ($field['type'] === 'checkboxes') {
                continue;
            }

            $value = $item->getAttribute($name);

            if ($field['type'] === 'datetime-local' && $value !== null) {
                $value = $item->{$name}?->format('Y-m-d\TH:i');
            }

            $values[$name] = $value;
        }

        return $values;
    }

    /**
     * Вибрані значення для M:M-чекбоксів та <select>.
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, array<int, int>>
     */
    private function selected(array $definition, Model $item): array
    {
        $selected = [];

        foreach ($definition['fields'] as $name => $field) {
            if (isset($field['pivot'])) {
                $selected[$name] = $item->{$field['pivot']}->pluck('id')->all();
            }
        }

        return $selected;
    }
}
