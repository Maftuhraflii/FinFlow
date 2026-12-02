<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BudgetService;
use App\Services\CategoryService;
use App\Services\SavingsService;
use App\Services\Transactions\TransactionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /** @var CategoryService $categoryService */
        $categoryService = app(CategoryService::class);
        /** @var TransactionService $transactionService */
        $transactionService = app(TransactionService::class);
        /** @var BudgetService $budgetService */
        $budgetService = app(BudgetService::class);
        /** @var SavingsService $savingsService */
        $savingsService = app(SavingsService::class);

        $user = User::firstOrCreate(
            ['email' => 'demo@finflow.test'],
            [
                'name' => 'Rizky Pratama',
                'password' => Hash::make('password123'),
                'currency' => 'IDR',
                'theme_preference' => 'system',
            ]
        );

        $categoryService->provisionDefaultsForUser($user);

        if ($user->accounts()->exists()) {
            return;
        }

        $accountsData = [
            ['name' => 'Cash', 'type' => 'cash', 'initial_balance' => 1500000, 'color' => '#059669', 'icon' => 'banknote', 'description' => 'Dompet tunai harian'],
            ['name' => 'Bank BCA', 'type' => 'bank', 'initial_balance' => 12500000, 'color' => '#1e3a8a', 'icon' => 'landmark', 'description' => 'Rekening utama gaji & transaksi'],
            ['name' => 'Bank BRI', 'type' => 'bank', 'initial_balance' => 5000000, 'color' => '#1d4ed8', 'icon' => 'landmark', 'description' => 'Rekening tabungan & cadangan'],
            ['name' => 'Bank Mandiri', 'type' => 'bank', 'initial_balance' => 8000000, 'color' => '#0f294a', 'icon' => 'landmark', 'description' => 'Rekening dana darurat & investasi'],
            ['name' => 'DANA', 'type' => 'ewallet', 'initial_balance' => 650000, 'color' => '#0284c7', 'icon' => 'smartphone', 'description' => 'Dompet digital untuk QRIS'],
            ['name' => 'OVO', 'type' => 'ewallet', 'initial_balance' => 450000, 'color' => '#7c3aed', 'icon' => 'smartphone', 'description' => 'E-wallet transportasi & tagihan'],
            ['name' => 'GoPay', 'type' => 'ewallet', 'initial_balance' => 550000, 'color' => '#0d9488', 'icon' => 'smartphone', 'description' => 'E-wallet pesan makan & ojek'],
        ];

        $accounts = [];
        foreach ($accountsData as $acc) {
            $accounts[$acc['name']] = Account::create([
                'user_id' => $user->id,
                'name' => $acc['name'],
                'type' => $acc['type'],
                'initial_balance' => $acc['initial_balance'],
                'current_balance' => $acc['initial_balance'],
                'description' => $acc['description'],
                'status' => 'active',
                'color' => $acc['color'],
                'icon' => $acc['icon'],
            ]);
        }

        $incomeCats = Category::forUser($user->id)->where('type', 'income')->pluck('id', 'name');
        $expenseCats = Category::forUser($user->id)->where('type', 'expense')->pluck('id', 'name');

        $now = now();

        // Seed 4 months of realistic transactions ending in current month
        for ($offset = 3; $offset >= 0; $offset--) {
            $monthDate = $now->copy()->subMonths($offset);
            $y = (int) $monthDate->year;
            $m = (int) $monthDate->month;

            $txList = [
                [
                    'title' => 'Gaji Bulanan ' . $monthDate->translatedFormat('F'),
                    'type' => Transaction::TYPE_INCOME,
                    'amount' => 11500000,
                    'category_id' => $incomeCats['Gaji'],
                    'account_id' => $accounts['Bank BCA']->id,
                    'transaction_date' => sprintf('%04d-%02d-01', $y, $m),
                    'payment_method' => 'Transfer Bank',
                    'notes' => 'Pembayaran gaji bulanan',
                ],
                [
                    'title' => 'Proyek Freelance UI/UX',
                    'type' => Transaction::TYPE_INCOME,
                    'amount' => $offset === 0 ? 2750000 : 2000000 + ($offset * 350000),
                    'category_id' => $incomeCats['Freelance'],
                    'account_id' => $accounts['Bank BRI']->id,
                    'transaction_date' => sprintf('%04d-%02d-10', $y, $m),
                    'payment_method' => 'Transfer Bank',
                    'notes' => 'Pelunasan invoice klien',
                ],
                [
                    'title' => 'Sewa Apartemen / Kos',
                    'type' => Transaction::TYPE_EXPENSE,
                    'amount' => 2500000,
                    'category_id' => $expenseCats['Tempat tinggal'],
                    'account_id' => $accounts['Bank BCA']->id,
                    'transaction_date' => sprintf('%04d-%02d-02', $y, $m),
                    'payment_method' => 'Transfer Bank',
                    'notes' => 'Tagihan sewa bulanan',
                ],
                [
                    'title' => 'Paket Internet & WiFi Rumah',
                    'type' => Transaction::TYPE_EXPENSE,
                    'amount' => 385000,
                    'category_id' => $expenseCats['Internet'],
                    'account_id' => $accounts['Bank BCA']->id,
                    'transaction_date' => sprintf('%04d-%02d-05', $y, $m),
                    'payment_method' => 'Virtual Account',
                    'notes' => 'Langganan fiber 100Mbps',
                ],
                [
                    'title' => 'Tagihan Listrik & Air',
                    'type' => Transaction::TYPE_EXPENSE,
                    'amount' => 475000 + ($offset * 25000),
                    'category_id' => $expenseCats['Tagihan'],
                    'account_id' => $accounts['DANA']->id,
                    'transaction_date' => sprintf('%04d-%02d-07', $y, $m),
                    'payment_method' => 'E-Wallet',
                    'notes' => 'Token listrik & PDAM',
                ],
                [
                    'title' => 'Belanja Kebutuhan Harian & Groceries',
                    'type' => Transaction::TYPE_EXPENSE,
                    'amount' => 890000 + ($offset * 60000),
                    'category_id' => $expenseCats['Makanan'],
                    'account_id' => $accounts['GoPay']->id,
                    'transaction_date' => sprintf('%04d-%02d-09', $y, $m),
                    'payment_method' => 'QRIS',
                    'notes' => 'Belanja bahan makanan bulanan',
                ],
                [
                    'title' => 'Transportasi & BBM Mingguan',
                    'type' => Transaction::TYPE_EXPENSE,
                    'amount' => 420000,
                    'category_id' => $expenseCats['Transportasi'],
                    'account_id' => $accounts['OVO']->id,
                    'transaction_date' => sprintf('%04d-%02d-12', $y, $m),
                    'payment_method' => 'E-Wallet',
                    'notes' => 'BBM & transportasi online',
                ],
                [
                    'title' => 'Top Up Saldo GoPay',
                    'type' => Transaction::TYPE_TRANSFER,
                    'amount' => 1000000,
                    'account_id' => $accounts['Bank BCA']->id,
                    'destination_account_id' => $accounts['GoPay']->id,
                    'transaction_date' => sprintf('%04d-%02d-04', $y, $m),
                    'payment_method' => 'Transfer Bank',
                    'notes' => 'Isi ulang e-wallet bulanan',
                ],
                [
                    'title' => 'Makan Malam & Kopi Akhir Pekan',
                    'type' => Transaction::TYPE_EXPENSE,
                    'amount' => 265000,
                    'category_id' => $expenseCats['Hiburan'],
                    'account_id' => $accounts['Cash']->id,
                    'transaction_date' => sprintf('%04d-%02d-14', $y, $m),
                    'payment_method' => 'Tunai',
                    'notes' => 'Hiburan akhir pekan',
                ],
            ];

            if ($offset === 0) {
                $txList[] = [
                    'title' => 'Pemeriksaan Kesehatan & Vitamin',
                    'type' => Transaction::TYPE_EXPENSE,
                    'amount' => 350000,
                    'category_id' => $expenseCats['Kesehatan'],
                    'account_id' => $accounts['Bank BCA']->id,
                    'transaction_date' => $now->copy()->startOfMonth()->addDays(min(15, max(0, $now->day - 1)))->toDateString(),
                    'payment_method' => 'Kartu Debit',
                    'notes' => 'Checkup rutin & suplemen',
                ];
                $txList[] = [
                    'title' => 'Kursus Online Laravel & Cloud',
                    'type' => Transaction::TYPE_EXPENSE,
                    'amount' => 450000,
                    'category_id' => $expenseCats['Pendidikan'],
                    'account_id' => $accounts['Bank BCA']->id,
                    'transaction_date' => $now->copy()->startOfMonth()->addDays(min(11, max(0, $now->day - 1)))->toDateString(),
                    'payment_method' => 'Virtual Account',
                    'notes' => 'Upgrade skill pengembangan web',
                ];
            }

            foreach ($txList as $tx) {
                // Ensure date is not in the future relative to today when offset is 0
                $txDate = \Carbon\Carbon::parse($tx['transaction_date']);
                if ($offset === 0 && $txDate->greaterThan($now)) {
                    $tx['transaction_date'] = $now->toDateString();
                }
                $transactionService->create($user, $tx);
            }
        }

        // Seed monthly budgets for current month
        $curMonth = (int) $now->month;
        $curYear = (int) $now->year;
        $budgetsData = [
            ['category_id' => $expenseCats['Makanan'], 'amount' => 1000000, 'notes' => 'Anggaran makan & groceries bulanan'],
            ['category_id' => $expenseCats['Transportasi'], 'amount' => 500000, 'notes' => 'BBM, parkir, dan ojek online'],
            ['category_id' => $expenseCats['Hiburan'], 'amount' => 300000, 'notes' => 'Nonton, kopi, dan rekreasi'],
            ['category_id' => $expenseCats['Tagihan'], 'amount' => 600000, 'notes' => 'Listrik & air bulanan'],
            ['category_id' => $expenseCats['Tempat tinggal'], 'amount' => 2500000, 'notes' => 'Sewa tempat tinggal bulanan'],
        ];

        foreach ($budgetsData as $b) {
            $budgetService->create($user, [
                'category_id' => $b['category_id'],
                'amount' => $b['amount'],
                'period_type' => 'monthly',
                'month' => $curMonth,
                'year' => $curYear,
                'notes' => $b['notes'],
            ]);
        }

        // Seed Savings Goals & Contributions
        $goal1 = $savingsService->createGoal($user, [
            'name' => 'Dana Darurat 6 Bulan',
            'target_amount' => 30000000,
            'start_date' => $now->copy()->subMonths(3)->toDateString(),
            'target_date' => $now->copy()->addMonths(9)->toDateString(),
            'account_id' => $accounts['Bank Mandiri']->id,
            'description' => 'Dana cadangan darurat keluarga',
            'color' => '#1e3a8a',
            'icon' => 'shield',
        ]);
        $savingsService->addContribution($goal1, [
            'type' => 'deposit',
            'amount' => 6500000,
            'contribution_date' => $now->copy()->subMonths(2)->toDateString(),
            'notes' => 'Alokasi awal dana darurat',
        ]);
        $savingsService->addContribution($goal1, [
            'type' => 'deposit',
            'amount' => 2500000,
            'contribution_date' => $now->copy()->subMonth()->toDateString(),
            'notes' => 'Setoran rutin bulan lalu',
        ]);

        $goal2 = $savingsService->createGoal($user, [
            'name' => 'Membeli Laptop Kerja Baru',
            'target_amount' => 18000000,
            'start_date' => $now->copy()->subMonths(2)->toDateString(),
            'target_date' => $now->copy()->addMonths(5)->toDateString(),
            'account_id' => $accounts['Bank BRI']->id,
            'description' => 'Upgrade laptop untuk produktivitas kerja',
            'color' => '#059669',
            'icon' => 'laptop',
        ]);
        $savingsService->addContribution($goal2, [
            'type' => 'deposit',
            'amount' => 4500000,
            'contribution_date' => $now->copy()->subMonth()->toDateString(),
            'notes' => 'Sisihan hasil proyek freelance',
        ]);

        $goal3 = $savingsService->createGoal($user, [
            'name' => 'Liburan Akhir Tahun',
            'target_amount' => 8000000,
            'start_date' => $now->copy()->subMonth()->toDateString(),
            'target_date' => $now->copy()->addMonths(4)->toDateString(),
            'account_id' => $accounts['Bank BCA']->id,
            'description' => 'Tiket perjalanan & akomodasi liburan',
            'color' => '#0284c7',
            'icon' => 'plane',
        ]);
        $savingsService->addContribution($goal3, [
            'type' => 'deposit',
            'amount' => 2000000,
            'contribution_date' => $now->copy()->subDays(10)->toDateString(),
            'notes' => 'Setoran tabungan liburan',
        ]);
    }
}
