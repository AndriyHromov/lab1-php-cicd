<?php

declare(strict_types=1);

namespace App\Http\Requests\Ui;

class StoreEntityRequest extends EntityRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return $this->buildRules($this->definition());
    }
}
