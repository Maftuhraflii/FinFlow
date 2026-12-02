<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccountRequest;
use App\Models\Account;
use App\Models\Transaction;
use App\Services\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(
        private readonly AccountService $accountService
    ) {
    }

    public function index(Request $request): View
    {
        $accounts = Account::forUser($request->user()->id)
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        return view('accounts.index', [
            'accounts' => $accounts,
            'totalBalance' => (float) $accounts->sum('current_balance'),
            'totalInitial' => (float) $accounts->sum('initial_balance'),
            'accountTypes' => Account::TYPES,
        ]);
    }

    public function store(AccountRequest $request): RedirectResponse
    {
        $this->authorize('create', Account::class);

        $account = $this->accountService->create($request->user(), $request->validated());

        return back()->with('success', 'Rekening "' . $account->name . '" berhasil ditambahkan.');
    }

    public function show(Request $request, Account $account): View
    {
        $this->authorize('view', $account);

        $transactions = Transaction::query()
            ->with(['category', 'account', 'destinationAccount'])
            ->forUser($request->user()->id)
            ->where(function ($q) use ($account) {
                $q->where('account_id', $account->id)
                    ->orWhere('destination_account_id', $account->id);
            })
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('accounts.show', [
            'account' => $account,
            'ledger' => $this->accountService->getAccountLedgerSummary($account),
            'transactions' => $transactions,
        ]);
    }

    public function update(AccountRequest $request, Account $account): RedirectResponse
    {
        $this->authorize('update', $account);

        $updated = $this->accountService->update($account, $request->validated());

        return back()->with('success', 'Rekening "' . $updated->name . '" berhasil diperbarui.');
    }

    public function destroy(Account $account): RedirectResponse
    {
        $this->authorize('delete', $account);

        $name = $account->name;
        $this->accountService->delete($account);

        return redirect()->route('accounts.index')
            ->with('success', 'Rekening "' . $name . '" berhasil dihapus.');
    }
}
