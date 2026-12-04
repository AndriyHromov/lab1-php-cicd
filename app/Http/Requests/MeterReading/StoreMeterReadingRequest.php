<?php

declare(strict_types=1);

namespace App\Http\Requests\MeterReading;

use App\Models\Meter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Валідація показника лічильника з урахуванням батьківського ресурсу
 * (скопована прив'язка захищає від IDOR).
 */
class StoreMeterReadingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $routeMeter = $this->route('meter');
        $meterId = $routeMeter instanceof Meter ? $routeMeter->getKey() : $routeMeter;

        return [
            'value' => ['required', 'numeric', 'min:0'],
            'reading_date' => ['required', 'date_format:Y-m-d'],
            'period' => [
                'required',
                'string',
                'regex:/^\d{4}-(0[1-9]|1[0-2])$/',
                Rule::unique('meter_readings', 'period')->where(fn ($query) => $query->where('meter_id', $meterId)),
            ],
            'source' => ['sometimes', 'string', 'in:consumer,operator'],
        ];
    }
}
