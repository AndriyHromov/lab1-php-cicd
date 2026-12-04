<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Бізнес-логіка особового рахунку: 1:M зв'язки та M:M синхронізація тарифів.
 */
class AccountService
{
    /** @var list<string> */
    private const RELATIONS = [
        'consumer:id,user_id,phone',
        'consumer.user:id,name,email',
        'provider:id,name,edrpou',
        'tariffs:id,name,service_type,price_per_unit,unit',
        'meters:id,account_id,serial_number,type,is_active',
    ];

    public function getPaginatedList(int $perPage = 15): LengthAwarePaginator
    {
        return Account::query()
            ->with(self::RELATIONS)
            ->orderBy('number')
            ->paginate($perPage);
    }

    public function findWithRelations(int $id): ?Account
    {
        return Account::query()
            ->with([
                'consumer.user',
                'provider.tariffs',
                'tariffs',
                'meters.readings',
                'invoices.payments',
            ])
            ->find($id);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): Account
    {
        /** @var Account $account */
        $account = DB::transaction(function () use ($data): Account {
            /** @var Account $account */
            $account = Account::create([
                'number' => $data['number'],
                'consumer_id' => $data['consumer_id'],
                'provider_id' => $data['provider_id'],
                'address' => $data['address'],
                'status' => $data['status'] ?? 'active',
                'balance' => $data['balance'] ?? 0,
            ]);

            $account->tariffs()->sync($data['tariffs'] ?? []);

            return $account;
        });

        return $account->load(['consumer.user', 'provider', 'tariffs', 'meters']);
    }

    /** @param array<string, mixed> $data */
    public function update(Account $account, array $data): Account
    {
        /** @var Account $account */
        $account = DB::transaction(function () use ($account, $data): Account {
            $tariffs = array_key_exists('tariffs', $data) ? $data['tariffs'] : null;
            $attributes = $data;
            unset($attributes['tariffs']);

            if ($attributes !== []) {
                $account->update($attributes);
            }

            if ($tariffs !== null) {
                $account->tariffs()->sync($tariffs);
            }

            return $account;
        });

        return $account->load(['consumer.user', 'provider', 'tariffs', 'meters']);
    }

    public function delete(Account $account): void
    {
        DB::transaction(fn () => $account->delete());
    }
}
