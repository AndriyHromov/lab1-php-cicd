<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Provider;
use App\Models\Tariff;
use Illuminate\Database\Eloquent\Collection;

/**
 * Бізнес-логіка довідників каталогу послуг (жадібне завантаження 1:M).
 */
class CatalogService
{
    /** @return Collection<int, Provider> */
    public function providers(): Collection
    {
        return Provider::query()
            ->with(['tariffs' => fn ($query) => $query->orderBy('service_type')])
            ->withCount('accounts', 'tariffs')
            ->orderBy('name')
            ->get();
    }

    public function provider(Provider $provider): Provider
    {
        return $provider->load([
            'tariffs' => fn ($query) => $query->orderBy('service_type'),
            'accounts.consumer.user',
        ]);
    }

    /** @return Collection<int, Tariff> */
    public function tariffs(): Collection
    {
        return Tariff::query()
            ->with('provider:id,name,edrpou')
            ->withCount('accounts', 'invoiceLines')
            ->orderBy('service_type')
            ->orderBy('name')
            ->get();
    }
}
