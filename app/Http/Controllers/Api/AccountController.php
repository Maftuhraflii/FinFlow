<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AccountRequest;
use App\Models\Account;
use App\Services\AccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function __construct(
        private readonly AccountService $accountService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Account::query()->forUser($request->user()->id);

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type') && array_key_exists((string) $request->query('type'), Account::TYPES)) {
            $query->where('type', $request->query('type'));
        }

        if ($request->filled('status') && array_key_exists((string) $request->query('status'), Account::STATUSES)) {
            $query->where('status', $request->query('status'));
        }

        $sortBy = (string) $request->query('sort_by', 'name');
        if (!in_array($sortBy, ['name', 'current_balance', 'initial_balance', 'created_at'], true)) {
            $sortBy = 'name';
        }

        $sortDir = strtolower((string) $request->query('sort_dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $accounts = $query
            ->orderBy($sortBy, $sortDir)
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Data rekening berhasil diambil.',
            'data' => $accounts,
            'meta' => [
                'total_balance' => round((float) Account::forUser($request->user()->id)->sum('current_balance'), 2),
                'total_initial_balance' => round((float) Account::forUser($request->user()->id)->sum('initial_balance'), 2),
            ],
        ]);
    }

    public function store(AccountRequest $request): JsonResponse
    {
        $this->authorize('create', Account::class);

        $account = $this->accountService->create($request->user(), $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Rekening berhasil ditambahkan.',
            'data' => $account,
        ], 201);
    }

    public function show(Request $request, Account $account): JsonResponse
    {
        $this->ensureOwnership($request, $account);

        return response()->json([
            'success' => true,
            'message' => 'Detail rekening berhasil diambil.',
            'data' => [
                'account' => $account,
                'ledger' => $this->accountService->getAccountLedgerSummary($account),
            ],
        ]);
    }

    public function update(AccountRequest $request, Account $account): JsonResponse
    {
        $this->ensureOwnership($request, $account);
        $this->authorize('update', $account);

        $updated = $this->accountService->update($account, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Rekening berhasil diperbarui.',
            'data' => $updated,
        ]);
    }

    public function destroy(Request $request, Account $account): JsonResponse
    {
        $this->ensureOwnership($request, $account);
        $this->authorize('delete', $account);

        $this->accountService->delete($account);

        return response()->json([
            'success' => true,
            'message' => 'Rekening berhasil dihapus.',
        ]);
    }

    private function ensureOwnership(Request $request, Account $account): void
    {
        abort_unless(
            (int) $account->user_id === (int) $request->user()->id,
            404,
            'Rekening tidak ditemukan.'
        );
    }
}
