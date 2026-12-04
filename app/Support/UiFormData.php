<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Спільні дані для Blade-форм: довідники <select>, поточні значення
 * та вибрані значення M:M. Винесені з контролерів для дотримання DRY.
 */
final class UiFormData
{
    /**
     * @param  array<string, mixed>  $definition
     * @return array<string, array<int, array{id: int, label: string}>>
     */
    public static function options(array $definition): array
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
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>
     */
    public static function values(array $definition, Model $item): array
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
     * @param  array<string, mixed>  $definition
     * @return array<string, array<int, int>>
     */
    public static function selected(array $definition, Model $item): array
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
