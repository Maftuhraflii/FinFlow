<?php

namespace Tests\Feature\Api;

use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use App\Services\CategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: string}
     */
    protected function createUserWithToken(array $attributes = []): array
    {
        $user = User::factory()->create($attributes);
        app(CategoryService::class)->provisionDefaultsForUser($user);

        $token = $user->createToken('feature-test')->plainTextToken;

        return [$user, $token];
    }

    protected function createAccount(User $user, array $overrides = []): Account
    {
        return Account::create(array_merge([
            'user_id' => $user->id,
            'name' => 'Test Bank',
            'type' => 'bank',
            'initial_balance' => 1000000,
            'current_balance' => 1000000,
            'description' => 'Rekening pengujian',
            'status' => 'active',
            'color' => '#1e3a8a',
            'icon' => 'landmark',
        ], $overrides));
    }

    protected function incomeCategory(User $user): Category
    {
        return Category::forUser($user->id)->where('type', 'income')->orderBy('id')->firstOrFail();
    }

    protected function expenseCategory(User $user): Category
    {
        return Category::forUser($user->id)->where('type', 'expense')->orderBy('id')->firstOrFail();
    }

    protected function authHeaders(string $token): array
    {
        // Setiap request API diuji sebagai request baru, sehingga user/token
        // dari request sebelumnya tidak boleh tersisa di guard Laravel.
        $this->app['auth']->forgetGuards();

        return [
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
        ];
    }
}
