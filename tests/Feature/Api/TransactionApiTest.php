<?php

namespace Tests\Feature\Api;

use App\Models\Account;
use App\Models\Category;
use App\Models\SavingsContribution;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Services\SavingsService;
use App\Services\Transactions\TransactionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class TransactionApiTest extends ApiTestCase
{
    public function test_transaction_index_supports_pagination_filters_search_and_sorting(): void
    {
        [$user, $token] = $this->createUserWithToken();
        $bank = $this->createAccount($user);
        $cash = $this->createAccount($user, [
            'name' => 'Cash',
            'type' => 'cash',
            'initial_balance' => 500000,
            'current_balance' => 500000,
        ]);

        $incomeCategory = $this->incomeCategory($user);
        $expenseCategory = $this->expenseCategory($user);
        $today = now()->toDateString();

        $service = app(TransactionService::class);
        $service->create($user, [
            'title' => 'Gaji Bulanan',
            'type' => Transaction::TYPE_INCOME,
            'amount' => 500000,
            'category_id' => $incomeCategory->id,
            'account_id' => $bank->id,
            'transaction_date' => $today,
        ]);
        $service->create($user, [
            'title' => 'Makan Siang',
            'type' => Transaction::TYPE_EXPENSE,
            'amount' => 200000,
            'category_id' => $expenseCategory->id,
            'account_id' => $cash->id,
            'transaction_date' => $today,
        ]);
        $service->create($user, [
            'title' => 'Tarik Tunai',
            'type' => Transaction::TYPE_TRANSFER,
            'amount' => 100000,
            'account_id' => $bank->id,
            'destination_account_id' => $cash->id,
            'transaction_date' => $today,
        ]);

        $response = $this->getJson('/api/transactions?per_page=2', $this->authHeaders($token));
        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.per_page', 2)
            ->assertJsonPath('data.total', 3);

        $this->getJson('/api/transactions?type=expense', $this->authHeaders($token))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.type', 'expense');

        $this->getJson('/api/transactions?category_id=' . $incomeCategory->id, $this->authHeaders($token))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.title', 'Gaji Bulanan');

        $this->getJson('/api/transactions?account_id=' . $cash->id, $this->authHeaders($token))
            ->assertOk()
            ->assertJsonPath('data.total', 2);

        $this->getJson('/api/transactions?search=Gaji', $this->authHeaders($token))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.title', 'Gaji Bulanan');

        $this->getJson(
            '/api/transactions?date_from=' . $today . '&date_to=' . $today . '&sort_by=amount&sort_dir=asc',
            $this->authHeaders($token)
        )
            ->assertOk()
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.data.0.amount', '100000.00');
    }

    public function test_income_creation_increases_account_balance(): void
    {
        [$user, $token] = $this->createUserWithToken();
        $account = $this->createAccount($user);
        $category = $this->incomeCategory($user);

        $response = $this->postJson('/api/transactions', [
            'title' => 'Gaji Proyek',
            'type' => 'income',
            'amount' => 500000,
            'category_id' => $category->id,
            'account_id' => $account->id,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'Transfer Bank',
            'notes' => 'Pemasukan pengujian',
        ], $this->authHeaders($token));

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'income')
            ->assertJsonPath('data.category.id', $category->id);

        $this->assertSame(1500000.0, (float) $account->fresh()->current_balance);
        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'title' => 'Gaji Proyek',
            'type' => 'income',
        ]);
    }

    public function test_expense_creation_decreases_account_balance(): void
    {
        [$user, $token] = $this->createUserWithToken();
        $account = $this->createAccount($user);
        $category = $this->expenseCategory($user);

        $this->postJson('/api/transactions', [
            'title' => 'Belanja',
            'type' => 'expense',
            'amount' => 125000,
            'category_id' => $category->id,
            'account_id' => $account->id,
            'transaction_date' => now()->toDateString(),
        ], $this->authHeaders($token))
            ->assertStatus(201)
            ->assertJsonPath('data.type', 'expense');

        $this->assertSame(875000.0, (float) $account->fresh()->current_balance);
    }

    public function test_transfer_creation_moves_balance_between_accounts(): void
    {
        [$user, $token] = $this->createUserWithToken();
        $source = $this->createAccount($user);
        $destination = $this->createAccount($user, [
            'name' => 'Tabungan',
            'initial_balance' => 200000,
            'current_balance' => 200000,
        ]);

        $this->postJson('/api/transactions', [
            'title' => 'Pindah Dana',
            'type' => 'transfer',
            'amount' => 300000,
            'account_id' => $source->id,
            'destination_account_id' => $destination->id,
            'transaction_date' => now()->toDateString(),
        ], $this->authHeaders($token))
            ->assertStatus(201)
            ->assertJsonPath('data.type', 'transfer')
            ->assertJsonPath('data.destination_account.id', $destination->id);

        $this->assertSame(700000.0, (float) $source->fresh()->current_balance);
        $this->assertSame(500000.0, (float) $destination->fresh()->current_balance);
    }

    public function test_transaction_detail_loads_relations_and_is_limited_to_owner(): void
    {
        [$user, $token] = $this->createUserWithToken();
        $account = $this->createAccount($user);
        $category = $this->incomeCategory($user);

        $transaction = app(TransactionService::class)->create($user, [
            'title' => 'Detail Test',
            'type' => 'income',
            'amount' => 75000,
            'category_id' => $category->id,
            'account_id' => $account->id,
            'transaction_date' => now()->toDateString(),
        ]);

        $this->getJson('/api/transactions/' . $transaction->id, $this->authHeaders($token))
            ->assertOk()
            ->assertJsonPath('data.id', $transaction->id)
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonPath('data.account.id', $account->id)
            ->assertJsonStructure([
                'data' => [
                    'category',
                    'account',
                    'destination_account',
                ],
            ]);

        [$otherUser, $otherToken] = $this->createUserWithToken();

        $this->getJson('/api/transactions/' . $transaction->id, $this->authHeaders($otherToken))
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    public function test_patch_updates_partial_fields_and_recalculates_balances(): void
    {
        [$user, $token] = $this->createUserWithToken();
        $cash = $this->createAccount($user, [
            'name' => 'Cash',
            'type' => 'cash',
            'initial_balance' => 200000,
            'current_balance' => 200000,
        ]);
        $expenseCategory = $this->expenseCategory($user);
        $incomeCategory = $this->incomeCategory($user);

        $transaction = app(TransactionService::class)->create($user, [
            'title' => 'Makan Siang',
            'type' => 'expense',
            'amount' => 150000,
            'category_id' => $expenseCategory->id,
            'account_id' => $cash->id,
            'transaction_date' => now()->toDateString(),
        ]);

        $this->assertSame(50000.0, (float) $cash->fresh()->current_balance);

        // PATCH hanya mengirim amount, field lain harus tetap.
        $this->patchJson('/api/transactions/' . $transaction->id, [
            'amount' => 50000,
        ], $this->authHeaders($token))
            ->assertOk()
            ->assertJsonPath('data.title', 'Makan Siang')
            ->assertJsonPath('data.type', 'expense');

        $this->assertSame(150000.0, (float) $cash->fresh()->current_balance);

        // Ubah jenis transaksi menjadi income tanpa mengirim amount.
        $this->patchJson('/api/transactions/' . $transaction->id, [
            'type' => 'income',
            'category_id' => $incomeCategory->id,
        ], $this->authHeaders($token))
            ->assertOk()
            ->assertJsonPath('data.type', 'income');

        $transaction->refresh();
        $this->assertSame('income', $transaction->type);
        $this->assertSame($incomeCategory->id, $transaction->category_id);
        $this->assertSame(250000.0, (float) $cash->fresh()->current_balance);
    }

    public function test_delete_transaction_reverts_balance(): void
    {
        [$user, $token] = $this->createUserWithToken();
        $account = $this->createAccount($user);
        $category = $this->incomeCategory($user);

        $transaction = app(TransactionService::class)->create($user, [
            'title' => 'Pemasukan Dihapus',
            'type' => 'income',
            'amount' => 100000,
            'category_id' => $category->id,
            'account_id' => $account->id,
            'transaction_date' => now()->toDateString(),
        ]);

        $this->assertSame(1100000.0, (float) $account->fresh()->current_balance);

        $this->deleteJson('/api/transactions/' . $transaction->id, [], $this->authHeaders($token))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(1000000.0, (float) $account->fresh()->current_balance);
        $this->assertDatabaseMissing('transactions', ['id' => $transaction->id]);
    }

    public function test_delete_transfer_reverts_both_accounts(): void
    {
        [$user, $token] = $this->createUserWithToken();
        $source = $this->createAccount($user);
        $destination = $this->createAccount($user, [
            'name' => 'Tabungan',
            'initial_balance' => 200000,
            'current_balance' => 200000,
        ]);

        $transaction = app(TransactionService::class)->create($user, [
            'title' => 'Transfer Dihapus',
            'type' => 'transfer',
            'amount' => 300000,
            'account_id' => $source->id,
            'destination_account_id' => $destination->id,
            'transaction_date' => now()->toDateString(),
        ]);

        $this->deleteJson('/api/transactions/' . $transaction->id, [], $this->authHeaders($token))
            ->assertOk();

        $this->assertSame(1000000.0, (float) $source->fresh()->current_balance);
        $this->assertSame(200000.0, (float) $destination->fresh()->current_balance);
    }

    public function test_validation_rejects_invalid_amount_and_foreign_account_or_category(): void
    {
        [$user, $token] = $this->createUserWithToken();
        $account = $this->createAccount($user);
        $category = $this->incomeCategory($user);

        $this->postJson('/api/transactions', [
            'title' => 'Nominal Salah',
            'type' => 'income',
            'amount' => 0,
            'category_id' => $category->id,
            'account_id' => $account->id,
            'transaction_date' => now()->toDateString(),
        ], $this->authHeaders($token))
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors('amount');

        [$otherUser] = $this->createUserWithToken();
        $foreignAccount = $this->createAccount($otherUser);
        $foreignCategory = $this->incomeCategory($otherUser);

        $this->postJson('/api/transactions', [
            'title' => 'Rekening Orang Lain',
            'type' => 'income',
            'amount' => 10000,
            'category_id' => $category->id,
            'account_id' => $foreignAccount->id,
            'transaction_date' => now()->toDateString(),
        ], $this->authHeaders($token))
            ->assertStatus(422)
            ->assertJsonValidationErrors('account_id');

        $this->postJson('/api/transactions', [
            'title' => 'Kategori Orang Lain',
            'type' => 'income',
            'amount' => 10000,
            'category_id' => $foreignCategory->id,
            'account_id' => $account->id,
            'transaction_date' => now()->toDateString(),
        ], $this->authHeaders($token))
            ->assertStatus(422)
            ->assertJsonValidationErrors('category_id');

        $expenseCategory = $this->expenseCategory($user);

        $this->postJson('/api/transactions', [
            'title' => 'Kategori Tidak Sesuai',
            'type' => 'income',
            'amount' => 10000,
            'category_id' => $expenseCategory->id,
            'account_id' => $account->id,
            'transaction_date' => now()->toDateString(),
        ], $this->authHeaders($token))
            ->assertStatus(422)
            ->assertJsonValidationErrors('category_id');
    }

    public function test_other_user_cannot_update_or_delete_transaction(): void
    {
        [$owner] = $this->createUserWithToken();
        $account = $this->createAccount($owner);
        $category = $this->incomeCategory($owner);

        $transaction = app(TransactionService::class)->create($owner, [
            'title' => 'Milik Owner',
            'type' => 'income',
            'amount' => 50000,
            'category_id' => $category->id,
            'account_id' => $account->id,
            'transaction_date' => now()->toDateString(),
        ]);

        [, $otherToken] = $this->createUserWithToken();

        $this->patchJson('/api/transactions/' . $transaction->id, [
            'title' => 'Dibajak',
        ], $this->authHeaders($otherToken))->assertStatus(404);

        $this->deleteJson('/api/transactions/' . $transaction->id, [], $this->authHeaders($otherToken))
            ->assertStatus(404);

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'title' => 'Milik Owner',
        ]);
    }

    public function test_savings_linked_transaction_cannot_be_deleted_from_transactions_api(): void
    {
        [$user, $token] = $this->createUserWithToken();
        $source = $this->createAccount($user);
        $savingsAccount = $this->createAccount($user, [
            'name' => 'Rekening Tabungan',
            'initial_balance' => 0,
            'current_balance' => 0,
        ]);

        $goal = SavingsGoal::create([
            'user_id' => $user->id,
            'name' => 'Dana Darurat',
            'target_amount' => 5000000,
            'current_amount' => 0,
            'start_date' => now()->toDateString(),
            'account_id' => $savingsAccount->id,
            'status' => 'active',
        ]);

        app(SavingsService::class)->addContribution($goal, [
            'type' => 'deposit',
            'amount' => 100000,
            'contribution_date' => now()->toDateString(),
            'account_id' => $source->id,
            'create_transfer' => 1,
        ]);

        $contribution = SavingsContribution::where('savings_goal_id', $goal->id)->firstOrFail();
        $this->assertNotNull($contribution->transaction_id);

        $this->deleteJson(
            '/api/transactions/' . $contribution->transaction_id,
            [],
            $this->authHeaders($token)
        )
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors('transaction');

        $this->assertDatabaseHas('transactions', ['id' => $contribution->transaction_id]);
    }

    public function test_income_attachment_is_stored_and_validated(): void
    {
        Storage::fake('public');

        [$user, $token] = $this->createUserWithToken();
        $account = $this->createAccount($user);
        $category = $this->incomeCategory($user);

        $response = $this->post('/api/transactions', [
            'title' => 'Pemasukan dengan Lampiran',
            'type' => 'income',
            'amount' => 25000,
            'category_id' => $category->id,
            'account_id' => $account->id,
            'transaction_date' => now()->toDateString(),
            'attachment' => UploadedFile::fake()->image('bukti.jpg', 200, 200),
        ], $this->authHeaders($token));

        $response->assertStatus(201);

        $transaction = Transaction::findOrFail($response->json('data.id'));
        $this->assertNotNull($transaction->attachment_path);
        Storage::disk('public')->assertExists($transaction->attachment_path);

        $this->post('/api/transactions', [
            'title' => 'Lampiran Salah',
            'type' => 'income',
            'amount' => 25000,
            'category_id' => $category->id,
            'account_id' => $account->id,
            'transaction_date' => now()->toDateString(),
            'attachment' => UploadedFile::fake()->create('script.php', 10, 'application/x-php'),
        ], $this->authHeaders($token))
            ->assertStatus(422)
            ->assertJsonValidationErrors('attachment');
    }
}
