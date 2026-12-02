<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionRequest;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Services\Transactions\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(
        private readonly TransactionService $transactionService
    ) {
    }

    public function index(Request $request): View
    {
        return $this->renderList($request, null);
    }

    public function income(Request $request): View
    {
        return $this->renderList($request, Transaction::TYPE_INCOME);
    }

    public function expense(Request $request): View
    {
        return $this->renderList($request, Transaction::TYPE_EXPENSE);
    }

    public function store(TransactionRequest $request): RedirectResponse
    {
        $this->authorize('create', Transaction::class);

        $transaction = $this->transactionService->create(
            $request->user(),
            $request->validated(),
            $request->file('attachment')
        );

        return back()->with('success', 'Transaksi "' . $transaction->title . '" berhasil ditambahkan dan saldo telah diperbarui.');
    }

    public function show(Request $request, Transaction $transaction): View|JsonResponse
    {
        $this->authorize('view', $transaction);

        $transaction->load(['category', 'account', 'destinationAccount']);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $transaction->id,
                'title' => $transaction->title,
                'type' => $transaction->type,
                'type_label' => $transaction->type_label,
                'amount' => (float) $transaction->amount,
                'category_id' => $transaction->category_id,
                'category_name' => $transaction->category?->name,
                'category_color' => $transaction->category?->color,
                'account_id' => $transaction->account_id,
                'account_name' => $transaction->account?->name,
                'destination_account_id' => $transaction->destination_account_id,
                'destination_account_name' => $transaction->destinationAccount?->name,
                'transaction_date' => $transaction->transaction_date->format('Y-m-d'),
                'transaction_date_formatted' => $transaction->transaction_date->translatedFormat('d F Y'),
                'payment_method' => $transaction->payment_method,
                'notes' => $transaction->notes,
                'attachment_url' => $transaction->attachment_url,
            ]);
        }

        return view('transactions.show', [
            'transaction' => $transaction,
        ]);
    }

    public function update(TransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $this->authorize('update', $transaction);

        $updated = $this->transactionService->update(
            $transaction,
            $request->validated(),
            $request->file('attachment'),
            $request->boolean('remove_attachment')
        );

        return back()->with('success', 'Transaksi "' . $updated->title . '" berhasil diperbarui.');
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        $this->authorize('delete', $transaction);

        $title = $transaction->title;
        $this->transactionService->delete($transaction);

        return back()->with('success', 'Transaksi "' . $title . '" berhasil dihapus dan saldo telah disesuaikan.');
    }

    private function renderList(Request $request, ?string $forcedType): View
    {
        $user = $request->user();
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

        if ($forcedType) {
            $filters['type'] = $forcedType;
        }

        $transactions = $this->transactionService->paginateForUser($user, $filters, 15);

        $summaryQuery = $this->transactionService->buildFilteredQuery($user, $filters);
        $summaryRows = (clone $summaryQuery)
            ->reorder()
            ->selectRaw('type, SUM(amount) as total, COUNT(*) as cnt')
            ->groupBy('type')
            ->get()
            ->keyBy('type');

        return view('transactions.index', [
            'transactions' => $transactions,
            'filters' => $filters,
            'forcedType' => $forcedType,
            'accounts' => Account::forUser($user->id)->orderBy('name')->get(),
            'activeAccounts' => Account::forUser($user->id)->where('status', 'active')->orderBy('name')->get(),
            'categories' => Category::forUser($user->id)->orderBy('type')->orderBy('name')->get(),
            'incomeCategories' => Category::forUser($user->id)->where('type', 'income')->orderBy('name')->get(),
            'expenseCategories' => Category::forUser($user->id)->where('type', 'expense')->orderBy('name')->get(),
            'paymentMethods' => Transaction::PAYMENT_METHODS,
            'filteredIncome' => (float) ($summaryRows['income']->total ?? 0),
            'filteredExpense' => (float) ($summaryRows['expense']->total ?? 0),
            'filteredTransfer' => (float) ($summaryRows['transfer']->total ?? 0),
            'filteredCount' => (int) $summaryRows->sum('cnt'),
        ]);
    }
}
