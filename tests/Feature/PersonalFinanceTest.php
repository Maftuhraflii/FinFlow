<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\SavingsContribution;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BudgetService;
use App\Services\CategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonalFinanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receives_default_categories_and_cash_account(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'testuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $user = User::where('email', 'testuser@example.com')->firstOrFail();
        $this->assertEquals(7, $user->categories()->where('type', 'income')->count());
        $this->assertEquals(10, $user->categories()->where('type', 'expense')->count());
        $this->assertEquals(1, $user->accounts()->where('name', 'Cash')->count());
    }

    public function test_income_expense_and_transfer_maintain_exact_account_and_total_balances(): void
    {
        $user = User::factory()->create();
        app(CategoryService::class)->provisionDefaultsForUser($user);

        $bca = Account::create([
            'user_id' => $user->id,
            'name' => 'Bank BCA',
            'type' => 'bank',
            'initial_balance' => 1000000,
            'current_balance' => 1000000,
            'status' => 'active',
        ]);
        $cash = Account::create([
            'user_id' => $user->id,
            'name' => 'Cash',
            'type' => 'cash',
            'initial_balance' => 200000,
            'current_balance' => 200000,
            'status' => 'active',
        ]);

        $salaryCat = Category::forUser($user->id)->where('type', 'income')->firstOrFail();
        $foodCat = Category::forUser($user->id)->where('type', 'expense')->firstOrFail();

        $this->actingAs($user);

        // 1. Income +500,000 to BCA -> BCA = 1,500,000
        $this->post(route('transactions.store'), [
            'title' => 'Gaji',
            'type' => 'income',
            'amount' => 500000,
            'category_id' => $salaryCat->id,
            'account_id' => $bca->id,
            'transaction_date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        // 2. Expense -150,000 from Cash -> Cash = 50,000
        $this->post(route('transactions.store'), [
            'title' => 'Makan Siang',
            'type' => 'expense',
            'amount' => 150000,
            'category_id' => $foodCat->id,
            'account_id' => $cash->id,
            'transaction_date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        // 3. Transfer 300,000 from BCA -> Cash -> BCA = 1,200,000, Cash = 350,000
        $this->post(route('transactions.store'), [
            'title' => 'Tarik Tunai',
            'type' => 'transfer',
            'amount' => 300000,
            'account_id' => $bca->id,
            'destination_account_id' => $cash->id,
            'transaction_date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        $bca->refresh();
        $cash->refresh();
        $this->assertEquals(1200000.00, (float) $bca->current_balance);
        $this->assertEquals(350000.00, (float) $cash->current_balance);

        // Total = 1,550,000 (initial 1,200,000 + income 500,000 - expense 150,000; transfer does NOT double count!)
        $this->assertEquals(1550000.00, (float) $bca->current_balance + (float) $cash->current_balance);

        // 4. Update the expense from 150,000 to 50,000 -> Cash = 450,000
        $expenseTx = Transaction::where('user_id', $user->id)->where('type', 'expense')->firstOrFail();
        $this->put(route('transactions.update', $expenseTx), [
            'title' => 'Makan Siang Hemat',
            'type' => 'expense',
            'amount' => 50000,
            'category_id' => $foodCat->id,
            'account_id' => $cash->id,
            'transaction_date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        $cash->refresh();
        $this->assertEquals(450000.00, (float) $cash->current_balance);

        // 5. Delete the transfer -> reverts BCA +300,000 and Cash -300,000
        $transferTx = Transaction::where('user_id', $user->id)->where('type', 'transfer')->firstOrFail();
        $this->delete(route('transactions.destroy', $transferTx))->assertSessionHasNoErrors();

        $bca->refresh();
        $cash->refresh();
        $this->assertEquals(1500000.00, (float) $bca->current_balance);
        $this->assertEquals(150000.00, (float) $cash->current_balance);
    }

    public function test_used_category_cannot_be_deleted_and_user_data_is_isolated(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        app(CategoryService::class)->provisionDefaultsForUser($userA);

        $accountA = Account::create([
            'user_id' => $userA->id,
            'name' => 'BCA A',
            'type' => 'bank',
            'initial_balance' => 1000000,
            'current_balance' => 1000000,
            'status' => 'active',
        ]);
        $catA = Category::forUser($userA->id)->where('type', 'expense')->firstOrFail();

        $this->actingAs($userA)->post(route('transactions.store'), [
            'title' => 'Belanja',
            'type' => 'expense',
            'amount' => 100000,
            'category_id' => $catA->id,
            'account_id' => $accountA->id,
            'transaction_date' => now()->toDateString(),
        ]);

        // Deleting used category fails with validation error
        $this->actingAs($userA)
            ->delete(route('categories.destroy', $catA))
            ->assertSessionHasErrors('category');
        $this->assertDatabaseHas('categories', ['id' => $catA->id]);

        // User B cannot access User A's account or category
        $this->actingAs($userB)->get(route('accounts.show', $accountA))->assertForbidden();
        $this->actingAs($userB)->delete(route('categories.destroy', $catA))->assertForbidden();
    }

    public function test_budget_thresholds_and_savings_contributions_are_accurate(): void
    {
        $user = User::factory()->create();
        app(CategoryService::class)->provisionDefaultsForUser($user);
        $foodCat = Category::forUser($user->id)->where('name', 'Makanan')->firstOrFail();

        $acc1 = Account::create([
            'user_id' => $user->id,
            'name' => 'BCA',
            'type' => 'bank',
            'initial_balance' => 5000000,
            'current_balance' => 5000000,
            'status' => 'active',
        ]);
        $acc2 = Account::create([
            'user_id' => $user->id,
            'name' => 'Tabungan',
            'type' => 'bank',
            'initial_balance' => 0,
            'current_balance' => 0,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        // Budget Rp 1,000,000
        $this->post(route('budgets.store'), [
            'category_id' => $foodCat->id,
            'amount' => 1000000,
            'period_type' => 'monthly',
            'month' => now()->month,
            'year' => now()->year,
        ])->assertSessionHasNoErrors();

        $this->post(route('transactions.store'), [
            'title' => 'Makan Bulanan',
            'type' => 'expense',
            'amount' => 850000,
            'category_id' => $foodCat->id,
            'account_id' => $acc1->id,
            'transaction_date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        $budget = Budget::forUser($user->id)->firstOrFail();
        $metrics = app(BudgetService::class)->computeBudgetMetrics($budget);
        $this->assertEquals('warning', $metrics['status']);
        $this->assertEquals(85.0, $metrics['usage_percentage']);
        $this->assertEquals(150000.0, $metrics['remaining_amount']);

        // Savings goal with linked transfer contribution
        $this->post(route('savings.store'), [
            'name' => 'Laptop Baru',
            'target_amount' => 2000000,
            'start_date' => now()->toDateString(),
            'account_id' => $acc2->id,
        ])->assertSessionHasNoErrors();

        $goal = SavingsGoal::forUser($user->id)->firstOrFail();

        $this->post(route('savings.contributions.store', $goal), [
            'type' => 'deposit',
            'amount' => 1000000,
            'contribution_date' => now()->toDateString(),
            'account_id' => $acc1->id,
            'create_transfer' => 1,
        ])->assertSessionHasNoErrors();

        $goal->refresh();
        $acc1->refresh();
        $acc2->refresh();

        $this->assertEquals(1000000.0, (float) $goal->current_amount);
        // acc1: 5,000,000 - 850,000 (expense) - 1,000,000 (transfer) = 3,150,000
        $this->assertEquals(3150000.0, (float) $acc1->current_balance);
        $this->assertEquals(1000000.0, (float) $acc2->current_balance);

        // Deleting contribution reverses linked transfer cleanly (no double saldo!)
        $contrib = SavingsContribution::where('savings_goal_id', $goal->id)->firstOrFail();
        $this->delete(route('savings.contributions.destroy', [$goal, $contrib]))->assertSessionHasNoErrors();

        $goal->refresh();
        $acc1->refresh();
        $acc2->refresh();
        $this->assertEquals(0.0, (float) $goal->current_amount);
        $this->assertEquals(4150000.0, (float) $acc1->current_balance);
        $this->assertEquals(0.0, (float) $acc2->current_balance);
    }

    public function test_all_authenticated_pages_and_report_exports_render_successfully(): void
    {
        $this->seed();
        $user = User::where('email', 'demo@finflow.test')->firstOrFail();
        $this->actingAs($user);

        $this->get('/dashboard')->assertOk();
        $this->get('/transactions')->assertOk();
        $this->get('/transactions/income')->assertOk();
        $this->get('/transactions/expense')->assertOk();
        $this->get('/accounts')->assertOk();
        $this->get('/categories')->assertOk();
        $this->get('/budgets')->assertOk();
        $this->get('/savings')->assertOk();
        $this->get('/reports')->assertOk();
        $this->get('/settings')->assertOk();

        $pdfResponse = $this->get('/reports/export/pdf?filter_type=monthly');
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));

        $excelResponse = $this->get('/reports/export/excel?filter_type=monthly');
        $excelResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excelResponse->headers->get('Content-Type')
        );
    }
}
