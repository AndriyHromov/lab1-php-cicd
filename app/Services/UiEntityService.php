<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Універсальний сервіс CRUD для 11 сутностей предметної галузі, які
 * обслуговуються через SSR-інтерфейс. Знімає з контролера транзакції,
 * підготовку атрибутів і синхронізацію M:M зв'язків.
 */
class UiEntityService
{
    /**
     * @param  array<string, mixed>  $definition
     */
    public function paginate(array $definition, int $perPage = 10): LengthAwarePaginator
    {
        /** @var class-string<Model> $modelClass */
        $modelClass = $definition['model'];

        return $modelClass::query()
            ->with($definition['with'] ?? [])
            ->orderBy($definition['orderBy'] ?? 'id')
            ->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    public function find(array $definition, int|string $id): Model
    {
        /** @var class-string<Model> $modelClass */
        $modelClass = $definition['model'];

        /** @var Model $item */
        $item = $modelClass::query()
            ->with($definition['with'] ?? [])
            ->findOrFail((int) $id);

        return $item;
    }

    /**
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $validated
     */
    public function create(array $definition, array $validated, ?User $user = null): Model
    {
        /** @var class-string<Model> $modelClass */
        $modelClass = $definition['model'];

        /** @var Model $item */
        $item = DB::transaction(function () use ($modelClass, $definition, $validated, $user): Model {
            /** @var Model $item */
            $item = $modelClass::create($this->attributes($definition, $validated, $user));
            $this->syncPivot($item, $definition, $validated);

            return $item;
        });

        return $item->load($definition['with'] ?? []);
    }

    /**
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $validated
     */
    public function update(Model $item, array $definition, array $validated): Model
    {
        /** @var Model $item */
        $item = DB::transaction(function () use ($item, $definition, $validated): Model {
            $attributes = $this->attributes($definition, $validated, null, $item);

            if ($attributes !== []) {
                $item->update($attributes);
            }

            $this->syncPivot($item, $definition, $validated);

            return $item;
        });

        return $item->load($definition['with'] ?? []);
    }

    public function delete(Model $item): void
    {
        DB::transaction(fn () => $item->delete());
    }

    /**
     * Підготовка значень полів: boolean-поля, хешування пароля,
     * автоматичний user_id та ігнорування порожніх nullable-полів.
     *
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function attributes(array $definition, array $validated, ?User $user = null, ?Model $item = null): array
    {
        $attributes = [];

        foreach ($definition['fields'] as $name => $field) {
            $type = $field['type'];

            if ($type === 'checkboxes') {
                continue;
            }

            if ($type === 'checkbox') {
                $attributes[$name] = (bool) ($validated[$name] ?? false);

                continue;
            }

            if (! array_key_exists($name, $validated)) {
                continue;
            }

            $value = $validated[$name];
            $isNullable = str_starts_with((string) ($field['rules'][0] ?? ''), 'nullable');

            if ($value === '' && $isNullable) {
                continue;
            }

            if ($type === 'password') {
                if ($value === null || $value === '') {
                    continue;
                }

                $value = Hash::make($value);
            }

            $attributes[$name] = $value;
        }

        // Власник рахунку призначається сервером, а не полем форми (захист від підміни).
        if ($user !== null
            && ! array_key_exists('user_id', $definition['fields'])
            && Schema::hasColumn((new $definition['model'])->getTable(), 'user_id')) {
            $attributes['user_id'] = $user->id;
        }

        return $attributes;
    }

    /**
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
}
