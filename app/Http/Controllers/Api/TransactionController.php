<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TransactionRequest;
use App\Models\Transaction;
use App\Services\Transactions\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function __construct(
        private readonly TransactionService $transactionService
    ) {
    }

    /**
     * Menampilkan daftar transaksi milik pengguna yang login.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only([
            'search',
            'type',
            'category_id',
            'account_id',
            'date_from',
            'date_to',
            'sort_by',
            'sort_dir',
        ]);

        $perPage = min(
            max((int) $request->query('per_page', 10), 1),
            100
        );

        $transactions = $this->transactionService->paginateForUser(
            $request->user(),
            $filters,
            $perPage
        );

        return response()->json([
            'success' => true,
            'message' => 'Data transaksi berhasil diambil.',
            'data' => $transactions,
        ]);
    }

    /**
     * Menambahkan transaksi baru.
     */
    public function store(TransactionRequest $request): JsonResponse
    {
        $transaction = $this->transactionService->create(
            $request->user(),
            $request->validated(),
            $request->file('attachment')
        );

        return response()->json([
            'success' => true,
            'message' => 'Transaksi berhasil ditambahkan.',
            'data' => $transaction,
        ], 201);
    }

    /**
     * Menampilkan detail satu transaksi.
     */
    public function show(Request $request, Transaction $transaction): JsonResponse
    {
        $this->ensureTransactionOwnership($request, $transaction);

        $transaction->load([
            'category',
            'account',
            'destinationAccount',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Detail transaksi berhasil diambil.',
            'data' => $transaction,
        ]);
    }

    /**
     * Memperbarui transaksi.
     */
    public function update(
        TransactionRequest $request,
        Transaction $transaction
    ): JsonResponse {
        $this->ensureTransactionOwnership($request, $transaction);

        $updated = $this->transactionService->update(
            $transaction,
            $request->validated(),
            $request->file('attachment'),
            $request->boolean('remove_attachment')
        );

        return response()->json([
            'success' => true,
            'message' => 'Transaksi berhasil diperbarui.',
            'data' => $updated,
        ]);
    }

    /**
     * Menghapus transaksi.
     */
    public function destroy(
        Request $request,
        Transaction $transaction
    ): JsonResponse {
        $this->ensureTransactionOwnership($request, $transaction);

        $this->transactionService->delete($transaction);

        return response()->json([
            'success' => true,
            'message' => 'Transaksi berhasil dihapus dan saldo telah disesuaikan.',
        ]);
    }

    /**
     * Memastikan transaksi hanya dapat diakses pemiliknya.
     */
    private function ensureTransactionOwnership(
        Request $request,
        Transaction $transaction
    ): void {
        abort_unless(
            (int) $transaction->user_id === (int) $request->user()->id,
            404,
            'Transaksi tidak ditemukan.'
        );
    }
}
