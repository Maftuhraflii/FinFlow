<?php

namespace Tests\Feature\Api;

use App\Models\Transaction;
use App\Services\FinanceSummaryService;
use App\Services\Transactions\TransactionService;

class DashboardReportApiTest extends ApiTestCase
{
    public function test_dashboard_requires_authentication(): void
    {
        $this->getJson('/api/dashboard')
            ->assertStatus(401)
            ->assertJsonPath('success', false);
    }

    public function test_dashboard_matches_web_finance_summary_service(): void
    {
        [$user, $token] = $this->createUserWithToken();
        $account = $this->createAccount($user);
        $this->seedCurrentMonthData($user, $account->id);

        $expected = app(FinanceSummaryService::class)->getDashboardData(
            $user,
            (int) now()->month,
            (int) now()->year
        );

        $response = $this->getJson(
            '/api/dashboard?month=' . now()->month . '&year=' . now()->year,
            $this->authHeaders($token)
        );

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.month', (int) now()->month)
            ->assertJsonPath('data.year', (int) now()->year)
            ->assertJsonStructure([
                'data' => [
                    'stats' => [
                        'total_balance',
                        'total_income',
                        'total_expense',
                        'net_balance',
                        'expense_rate',
                    ],
                    'expense_by_category',
                    'recent_transactions',
                    'charts' => [
                        'income_expense',
                        'expense_category',
                        'balance_progression',
                        'cash_flow',
                    ],
                ],
            ]);

        $this->assertEquals($expected['stats']['total_income'], $response->json('data.stats.total_income'));
        $this->assertEquals($expected['stats']['total_expense'], $response->json('data.stats.total_expense'));
        $this->assertEquals($expected['stats']['net_balance'], $response->json('data.stats.net_balance'));
        $this->assertEquals($expected['stats']['total_balance'], $response->json('data.stats.total_balance'));

        // Income 1.000.000, expense 250.000, saldo awal 1.000.000 => 1.750.000
        $this->assertEquals(1000000, $response->json('data.stats.total_income'));
        $this->assertEquals(250000, $response->json('data.stats.total_expense'));
        $this->assertEquals(750000, $response->json('data.stats.net_balance'));
        $this->assertEquals(1750000, $response->json('data.stats.total_balance'));
    }

    public function test_report_summary_uses_same_calculation_and_omits_full_transaction_list(): void
    {
        [$user, $token] = $this->createUserWithToken();
        $account = $this->createAccount($user);
        $this->seedCurrentMonthData($user, $account->id);

        $response = $this->getJson(
            '/api/reports/summary?filter_type=monthly&month=' . now()->month . '&year=' . now()->year,
            $this->authHeaders($token)
        );

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.filter_type', 'monthly')
            ->assertJsonPath('data.summary.total_income', 1000000)
            ->assertJsonPath('data.summary.total_expense', 250000)
            ->assertJsonPath('data.summary.net_balance', 750000)
            ->assertJsonPath('data.summary.transaction_count', 2)
            ->assertJsonMissingPath('data.transactions');

        $this->assertNotEmpty($response->json('data.expense_by_category'));
        $this->assertArrayHasKey('chart_series', $response->json('data'));
    }

    public function test_report_transactions_returns_paginated_transactions_for_period(): void
    {
        [$user, $token] = $this->createUserWithToken();
        $account = $this->createAccount($user);
        $this->seedCurrentMonthData($user, $account->id);

        $response = $this->getJson(
            '/api/reports/transactions?filter_type=monthly&month=' . now()->month
                . '&year=' . now()->year . '&per_page=1',
            $this->authHeaders($token)
        );

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.per_page', 1)
            ->assertJsonPath('meta.summary.total_income', 1000000)
            ->assertJsonPath('meta.summary.total_expense', 250000)
            ->assertJsonStructure([
                'data' => ['data', 'current_page', 'total'],
                'meta' => [
                    'period' => ['filter_type', 'label', 'start_date', 'end_date'],
                    'summary',
                ],
            ]);
    }

    public function test_report_is_scoped_to_authenticated_user(): void
    {
        [$userA, $tokenA] = $this->createUserWithToken();
        $accountA = $this->createAccount($userA);
        $this->seedCurrentMonthData($userA, $accountA->id);

        [$userB] = $this->createUserWithToken();
        $accountB = $this->createAccount($userB);
        app(TransactionService::class)->create($userB, [
            'title' => 'Pemasukan User B',
            'type' => Transaction::TYPE_INCOME,
            'amount' => 9999000,
            'category_id' => $this->incomeCategory($userB)->id,
            'account_id' => $accountB->id,
            'transaction_date' => now()->toDateString(),
        ]);

        $this->getJson(
            '/api/reports/summary?filter_type=monthly&month=' . now()->month . '&year=' . now()->year,
            $this->authHeaders($tokenA)
        )
            ->assertOk()
            ->assertJsonPath('data.summary.total_income', 1000000)
            ->assertJsonPath('data.summary.transaction_count', 2);
    }

    public function test_report_validation_rejects_invalid_filter(): void
    {
        [, $token] = $this->createUserWithToken();

        $this->getJson('/api/reports/summary?filter_type=tidak-valid', $this->authHeaders($token))
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors('filter_type');
    }

    private function seedCurrentMonthData($user, int $accountId): void
    {
        $service = app(TransactionService::class);
        $date = now()->toDateString();

        $service->create($user, [
            'title' => 'Pemasukan Dashboard',
            'type' => Transaction::TYPE_INCOME,
            'amount' => 1000000,
            'category_id' => $this->incomeCategory($user)->id,
            'account_id' => $accountId,
            'transaction_date' => $date,
        ]);

        $service->create($user, [
            'title' => 'Pengeluaran Dashboard',
            'type' => Transaction::TYPE_EXPENSE,
            'amount' => 250000,
            'category_id' => $this->expenseCategory($user)->id,
            'account_id' => $accountId,
            'transaction_date' => $date,
        ]);
    }
}
