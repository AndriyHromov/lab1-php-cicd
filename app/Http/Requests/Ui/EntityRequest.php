<?php

declare(strict_types=1);

namespace App\Http\Requests\Ui;

use App\Support\UiEntityRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Базовий FormRequest для універсального SSR-CRUD. Правила побудуються
 * з UiEntityRegistry, тому не дублюються в контролері чи API.
 */
abstract class EntityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    protected function definition(): array
    {
        return UiEntityRegistry::get(UiEntityRegistry::fromRoute());
    }

    /**
     * @param  array<string, mixed>  $definition
     * @return array<string, array<int, mixed>>
     */
    protected function buildRules(array $definition, ?Model $item = null): array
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
                    $scopeValue = $this->input($scopeColumn, $item?->{$scopeColumn});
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
}
