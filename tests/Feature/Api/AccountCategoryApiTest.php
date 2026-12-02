<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Transaction;
use App\Services\Transactions\TransactionService;

class AccountCategoryApiTest extends ApiTestCase
{
    public function test_account_index_is_scoped_to_authenticated_user(): void
    {
        [$user, $token] = $this->createUserWithToken();
        $this->createAccount($user, ['name' => 'Bank A', 'initial_balance' => 1000000, 'current_balance' => 1000000]);
        $this->createAccount($user, ['name' => 'Cash A', 'type' => 'cash', 'initial_balance' => 250000, 'current_balance' => 250000]);

        [$otherUser] = $this->createUserWithToken();
        $otherAccount = $this->createAccount($otherUser, ['name' => 'Bank B']);

        $response = $this->getJson('/api/accounts', $this->authHeaders($token));
        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 2);

        $returnedUserIds = collect($response->json('data.data'))->pluck('user_id')->unique()->values()->all();
        $this->assertSame([$user->id], $returnedUserIds);
        $this->assertSame(1250000.0, (float) $response->json('meta.total_balance'));

        $this->getJson('/api/accounts/' . $otherAccount->id, $this->authHeaders($token))
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    public function test_account_crud_recalculates_balance_and_protects_used_account(): void
    {
        [$user, $token] = $this->createUserWithToken();

        $create = $this->postJson('/api/accounts', [
            'name' => 'Rekening Baru',
            'type' => 'bank',
            'initial_balance' => 500000,
            'description' => 'Rekening untuk pengujian',
            'status' => 'active',
        ], $this->authHeaders($token));

        $create->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Rekening Baru')
            ->assertJsonPath('data.current_balance', '500000.00');

        $accountId = (int) $create->json('data.id');
        $category = $this->incomeCategory($user);

        app(TransactionService::class)->create($user, [
            'title' => 'Pemasukan Rekening',
            'type' => Transaction::TYPE_INCOME,
            'amount' => 100000,
            'category_id' => $category->id,
            'account_id' => $accountId,
            'transaction_date' => now()->toDateString(),
        ]);

        $this->patchJson('/api/accounts/' . $accountId, [
            'name' => 'Rekening Diubah',
            'initial_balance' => 600000,
        ], $this->authHeaders($token))
            ->assertOk()
            ->assertJsonPath('data.name', 'Rekening Diubah')
            ->assertJsonPath('data.type', 'bank')
            ->assertJsonPath('data.current_balance', '700000.00');

        $this->deleteJson('/api/accounts/' . $accountId, [], $this->authHeaders($token))
            ->assertStatus(422)
            ->assertJsonValidationErrors('account');

        $unused = $this->createAccount($user, ['name' => 'Rekening Kosong']);

        $this->deleteJson('/api/accounts/' . $unused->id, [], $this->authHeaders($token))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('accounts', ['id' => $unused->id]);
    }

    public function test_other_user_cannot_update_or_delete_account(): void
    {
        [$owner] = $this->createUserWithToken();
        $account = $this->createAccount($owner);

        [, $otherToken] = $this->createUserWithToken();

        $this->patchJson('/api/accounts/' . $account->id, [
            'name' => 'Dibajak',
        ], $this->authHeaders($otherToken))->assertStatus(404);

        $this->deleteJson('/api/accounts/' . $account->id, [], $this->authHeaders($otherToken))
            ->assertStatus(404);

        $this->assertDatabaseHas('accounts', ['id' => $account->id, 'name' => 'Test Bank']);
    }

    public function test_account_validation_returns_422(): void
    {
        [, $token] = $this->createUserWithToken();

        $this->postJson('/api/accounts', [
            'name' => '',
            'type' => 'tidak-valid',
            'initial_balance' => 'bukan-angka',
            'status' => 'tidak-valid',
        ], $this->authHeaders($token))
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['name', 'type', 'initial_balance', 'status']);
    }

    public function test_category_index_is_scoped_and_supports_crud(): void
    {
        [$user, $token] = $this->createUserWithToken();

        $response = $this->getJson('/api/categories?per_page=100', $this->authHeaders($token));
        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 17);

        $returnedUserIds = collect($response->json('data.data'))->pluck('user_id')->unique()->values()->all();
        $this->assertSame([$user->id], $returnedUserIds);

        $create = $this->postJson('/api/categories', [
            'name' => 'Kategori Custom',
            'type' => 'expense',
            'color' => '#123456',
            'icon' => 'coffee',
        ], $this->authHeaders($token));

        $create->assertStatus(201)
            ->assertJsonPath('data.name', 'Kategori Custom')
            ->assertJsonPath('data.is_default', false);

        $categoryId = (int) $create->json('data.id');

        $this->patchJson('/api/categories/' . $categoryId, [
            'name' => 'Kategori Custom Diubah',
        ], $this->authHeaders($token))
            ->assertOk()
            ->assertJsonPath('data.name', 'Kategori Custom Diubah')
            ->assertJsonPath('data.type', 'expense')
            ->assertJsonPath('data.color', '#123456')
            ->assertJsonPath('data.icon', 'coffee');

        $this->deleteJson('/api/categories/' . $categoryId, [], $this->authHeaders($token))
            ->assertOk();

        $this->assertDatabaseMissing('categories', ['id' => $categoryId]);
    }

    public function test_category_in_use_cannot_be_deleted_or_have_its_type_changed(): void
    {
        [$user, $token] = $this->createUserWithToken();
        $account = $this->createAccount($user);
        $category = $this->expenseCategory($user);

        app(TransactionService::class)->create($user, [
            'title' => 'Transaksi Kategori',
            'type' => Transaction::TYPE_EXPENSE,
            'amount' => 15000,
            'category_id' => $category->id,
            'account_id' => $account->id,
            'transaction_date' => now()->toDateString(),
        ]);

        $this->deleteJson('/api/categories/' . $category->id, [], $this->authHeaders($token))
            ->assertStatus(422)
            ->assertJsonValidationErrors('category');

        $this->patchJson('/api/categories/' . $category->id, [
            'type' => 'income',
        ], $this->authHeaders($token))
            ->assertStatus(422)
            ->assertJsonValidationErrors('type');

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'type' => 'expense']);
    }

    public function test_other_user_cannot_access_category(): void
    {
        [$owner] = $this->createUserWithToken();
        $category = $this->expenseCategory($owner);

        [, $otherToken] = $this->createUserWithToken();

        $this->getJson('/api/categories/' . $category->id, $this->authHeaders($otherToken))
            ->assertStatus(404);

        $this->patchJson('/api/categories/' . $category->id, [
            'name' => 'Dibajak',
        ], $this->authHeaders($otherToken))->assertStatus(404);

        $this->deleteJson('/api/categories/' . $category->id, [], $this->authHeaders($otherToken))
            ->assertStatus(404);

        $this->assertSame('Makanan', Category::findOrFail($category->id)->name);
    }

    public function test_category_validation_returns_422(): void
    {
        [, $token] = $this->createUserWithToken();

        $this->postJson('/api/categories', [
            'name' => '',
            'type' => 'transfer',
            'color' => '',
            'icon' => '',
        ], $this->authHeaders($token))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'type', 'color', 'icon']);
    }
}
