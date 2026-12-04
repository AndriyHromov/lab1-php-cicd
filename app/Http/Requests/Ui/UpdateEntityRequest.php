<?php

declare(strict_types=1);

namespace App\Http\Requests\Ui;

use Illuminate\Database\Eloquent\Model;

class UpdateEntityRequest extends EntityRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $definition = $this->definition();
        $modelClass = $definition['model'];

        /** @var Model|null $item */
        $item = $modelClass::query()->find($this->route('id'));

        return $this->buildRules($definition, $item);
    }
}
