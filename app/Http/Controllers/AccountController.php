<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Account;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Контролер особових рахунків.
 *
 * Демонструє зв'язки:
 *  - 1:M — рахунок має лічильники та нарахування (жадібне завантаження);
 *  - M:M — підключення тарифів через проміжну таблицю account_tariff
 *    із використанням методу sync().
 */
class AccountController extends Controller
{
    /**
     * GET /accounts — перелік рахунків з усіма зв'язками.
     */
    public function index(): JsonResponse
    {
        $accounts = Account::query()
            ->with([
                'consumer:id,user_id,phone',
                'consumer.user:id,name,email',
                'provider:id,name,edrpou',
                'tariffs:id,name,service_type,price_per_unit,unit',
                'meters:id,account_id,serial_number,type,is_active',
            ])
            ->orderBy('number')
            ->paginate(15);

        return response()->json([
            'status' => 'success',
            'data' => $accounts,
        ], 200);
    }

    /**
     * POST /accounts — створення рахунку та синхронізація зв'язку M:M.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'number' => ['required', 'string', 'max:32', 'unique:accounts,number'],
            'consumer_id' => ['required', 'integer', 'exists:consumers,id'],
            'provider_id' => ['required', 'integer', 'exists:providers,id'],
            'address' => ['required', 'string', 'max:255'],
            'status' => ['sometimes', 'string', 'in:active,suspended,closed'],
            'balance' => ['sometimes', 'numeric'],
            'tariffs' => ['sometimes', 'array'],
            'tariffs.*' => ['integer', 'exists:tariffs,id'],
        ]);

        /** @var Account $account */
        $account = DB::transaction(function () use ($validated): Account {
            $account = Account::create([
                'number' => $validated['number'],
                'consumer_id' => $validated['consumer_id'],
                'provider_id' => $validated['provider_id'],
                'address' => $validated['address'],
                'status' => $validated['status'] ?? 'active',
                'balance' => $validated['balance'] ?? 0,
            ]);

            // Синхронізація зв'язку M:M у pivot-таблиці account_tariff.
            $account->tariffs()->sync($validated['tariffs'] ?? []);

            return $account;
        });

        $account->load(['consumer.user', 'provider', 'tariffs', 'meters']);

        return response()->json([
            'status' => 'created',
            'data' => $account,
        ], 201);
    }

    /**
     * GET /accounts/{id} — перегляд рахунку зі зв'язками.
     */
    public function show(string $id): JsonResponse
    {
        $account = Account::with([
            'consumer.user',
            'provider.tariffs',
            'tariffs',
            'meters.readings',
            'invoices.payments',
        ])->find((int) $id);

        if ($account === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Особовий рахунок із вказаним ID не знайдено.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $account,
        ], 200);
    }

    /**
     * PUT/PATCH /accounts/{id} — оновлення та повторна синхронізація тарифів.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $account = Account::find((int) $id);

        if ($account === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Особовий рахунок із вказаним ID не знайдено.',
            ], 404);
        }

        $validated = $request->validate([
            'number' => [
                'sometimes',
                'string',
                'max:32',
                Rule::unique('accounts', 'number')->ignore($account->id),
            ],
            'address' => ['sometimes', 'string', 'max:255'],
            'status' => ['sometimes', 'string', 'in:active,suspended,closed'],
            'balance' => ['sometimes', 'numeric'],
            'tariffs' => ['sometimes', 'array'],
            'tariffs.*' => ['integer', 'exists:tariffs,id'],
        ]);

        DB::transaction(function () use ($account, $validated): void {
            $tariffs = $validated['tariffs'] ?? null;
            unset($validated['tariffs']);

            if ($validated !== []) {
                $account->update($validated);
            }

            // sync() видаляє зайві зв'язки та додає нові.
            if ($tariffs !== null) {
                $account->tariffs()->sync($tariffs);
            }
        });

        $account->load(['consumer.user', 'provider', 'tariffs', 'meters']);

        return response()->json([
            'status' => 'updated',
            'data' => $account,
        ], 200);
    }

    /**
     * DELETE /accounts/{id} — видалення рахунку.
     */
    public function destroy(string $id): JsonResponse
    {
        $account = Account::find((int) $id);

        if ($account === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Особовий рахунок із вказаним ID не знайдено.',
            ], 404);
        }

        $account->delete();

        return response()->json([
            'status' => 'deleted',
            'id' => (int) $id,
        ], 200);
    }
}
