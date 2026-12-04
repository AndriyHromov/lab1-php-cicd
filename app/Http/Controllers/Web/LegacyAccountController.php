<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\StoreAccountRequest;
use App\Http\Requests\Account\UpdateAccountRequest;
use App\Services\AccountService;
use Illuminate\Http\JsonResponse;

/**
 * JSON-сумісність LAB 5–6 (/accounts): 1:M та M:M через сервіс.
 */
class LegacyAccountController extends Controller
{
    public function __construct(
        private readonly AccountService $accountService,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->accountService->getPaginatedList(),
        ]);
    }

    public function store(StoreAccountRequest $request): JsonResponse
    {
        return response()->json([
            'status' => 'created',
            'data' => $this->accountService->create($request->validated()),
        ], 201);
    }

    public function show(string $account): JsonResponse
    {
        $model = $this->accountService->findWithRelations((int) $account);

        if ($model === null) {
            return $this->notFound();
        }

        return response()->json([
            'status' => 'success',
            'data' => $model,
        ]);
    }

    public function update(UpdateAccountRequest $request, string $account): JsonResponse
    {
        $model = $this->accountService->findWithRelations((int) $account);

        if ($model === null) {
            return $this->notFound();
        }

        return response()->json([
            'status' => 'updated',
            'data' => $this->accountService->update($model, $request->validated()),
        ]);
    }

    public function destroy(string $account): JsonResponse
    {
        $model = $this->accountService->findWithRelations((int) $account);

        if ($model === null) {
            return $this->notFound();
        }

        $this->accountService->delete($model);

        return response()->json([
            'status' => 'deleted',
            'id' => (int) $account,
        ]);
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => 'Особовий рахунок із вказаним ID не знайдено.',
        ], 404);
    }
}
