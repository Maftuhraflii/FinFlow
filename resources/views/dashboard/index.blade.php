@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard Keuangan')
@section('page_subtitle', 'Ringkasan kesehatan finansial periode ' . $dashboard['period_label'])

@section('topbar_actions')
    <button type="button"
            class="btn btn-navy btn-sm d-inline-flex align-items-center gap-1 px-3"
            data-bs-toggle="modal"
            data-bs-target="#transactionFormModal"
            data-tx-modal="create"
            data-default-type="expense"
            data-store-url="{{ route('transactions.store') }}">
        <i data-lucide="plus" style="width:16px;height:16px;"></i>
        <span class="d-none d-sm-inline">Tambah Transaksi</span>
    </button>
@endsection

@section('content')
@php
    $stats = $dashboard['stats'];
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
@endphp

{{-- Period Filter Bar --}}
<div class="ff-card p-3 mb-4">
    <form method="GET" action="{{ route('dashboard') }}" class="row g-2 align-items-center" data-no-loading>
        <div class="col-md-auto">
            <span class="fw-semibold small text-secondary d-flex align-items-center gap-2">
                <i data-lucide="calendar-range" style="width:16px;height:16px;"></i>
                Filter Periode:
            </span>
        </div>
        <div class="col-6 col-md-2">
            <select name="month" id="dashboardMonth" class="form-select form-select-sm">
                @foreach ($months as $num => $label)
                    <option value="{{ $num }}" {{ $dashboard['month'] === $num ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <select name="year" id="dashboardYear" class="form-select form-select-sm">
                @for ($y = now()->year + 1; $y >= now()->year - 5; $y--)
                    <option value="{{ $y }}" {{ $dashboard['year'] === $y ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-navy btn-sm px-3">Terapkan</button>
            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm">Bulan Ini</a>
        </div>
        <div class="col-md text-md-end small text-secondary">
            Saldo Bersih Periode:
            <strong class="tabular-nums {{ $stats['net_balance'] >= 0 ? 'text-success' : 'text-danger' }}">
                {{ \App\Support\MoneyFormatter::rupiah($stats['net_balance']) }}
            </strong>
        </div>
    </form>
</div>

{{-- 5 Key Statistics Cards --}}
<div class="row g-3 mb-4 row-cols-1 row-cols-sm-2 row-cols-xl-5">
    <div class="col">
        <div class="ff-card ff-card-hover ff-stat-card h-100">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="text-secondary small fw-semibold">Total Saldo</div>
                    <div class="fs-5 fw-bold tabular-nums mt-1 text-primary">
                        {{ \App\Support\MoneyFormatter::rupiah($stats['total_balance']) }}
                    </div>
                </div>
                <span class="ff-stat-icon is-balance">
                    <i data-lucide="wallet" style="width:21px;height:21px;"></i>
                </span>
            </div>
            <div class="small text-secondary">
                {{ $dashboard['accounts']->count() }} rekening terdaftar
            </div>
        </div>
    </div>

    <div class="col">
        <div class="ff-card ff-card-hover ff-stat-card h-100">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="text-secondary small fw-semibold">Total Pemasukan</div>
                    <div class="fs-5 fw-bold tabular-nums mt-1 text-success">
                        {{ \App\Support\MoneyFormatter::rupiah($stats['total_income']) }}
                    </div>
                </div>
                <span class="ff-stat-icon is-income">
                    <i data-lucide="trending-up" style="width:21px;height:21px;"></i>
                </span>
            </div>
            <div class="small">
                @php $incDelta = $stats['income_change_pct']; @endphp
                <span class="fw-semibold {{ $incDelta >= 0 ? 'text-success' : 'text-danger' }}">
                    {{ $incDelta >= 0 ? '+' : '' }}{{ $incDelta }}%
                </span>
                <span class="text-secondary">vs bulan lalu</span>
            </div>
        </div>
    </div>

    <div class="col">
        <div class="ff-card ff-card-hover ff-stat-card h-100">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="text-secondary small fw-semibold">Total Pengeluaran</div>
                    <div class="fs-5 fw-bold tabular-nums mt-1 text-danger">
                        {{ \App\Support\MoneyFormatter::rupiah($stats['total_expense']) }}
                    </div>
                </div>
                <span class="ff-stat-icon is-expense">
                    <i data-lucide="trending-down" style="width:21px;height:21px;"></i>
                </span>
            </div>
            <div class="small">
                @php $expDelta = $stats['expense_change_pct']; @endphp
                <span class="fw-semibold {{ $expDelta <= 0 ? 'text-success' : 'text-danger' }}">
                    {{ $expDelta >= 0 ? '+' : '' }}{{ $expDelta }}%
                </span>
                <span class="text-secondary">vs bulan lalu</span>
            </div>
        </div>
    </div>

    <div class="col">
        <div class="ff-card ff-card-hover ff-stat-card h-100">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="text-secondary small fw-semibold">Sisa Anggaran</div>
                    <div class="fs-5 fw-bold tabular-nums mt-1 {{ $stats['remaining_budget'] < 0 ? 'text-danger' : '' }}">
                        {{ \App\Support\MoneyFormatter::rupiah($stats['remaining_budget']) }}
                    </div>
                </div>
                <span class="ff-stat-icon is-warning">
                    <i data-lucide="pie-chart" style="width:21px;height:21px;"></i>
                </span>
            </div>
            <div class="small text-secondary">
                Terpakai {{ $stats['budget_usage_percentage'] }}% dari {{ \App\Support\MoneyFormatter::rupiah($stats['total_budget']) }}
            </div>
        </div>
    </div>

    <div class="col">
        <div class="ff-card ff-card-hover ff-stat-card h-100">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="text-secondary small fw-semibold">Total Tabungan</div>
                    <div class="fs-5 fw-bold tabular-nums mt-1">
                        {{ \App\Support\MoneyFormatter::rupiah($stats['total_savings']) }}
                    </div>
                </div>
                <span class="ff-stat-icon is-navy">
                    <i data-lucide="piggy-bank" style="width:21px;height:21px;"></i>
                </span>
            </div>
            <div class="small text-secondary">
                {{ $dashboard['savings_goals']->count() }} target keuangan aktif
            </div>
        </div>
    </div>
</div>

{{-- Additional Financial Metrics Row --}}
<div class="row g-3 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="ff-card p-3 h-100 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-secondary small">Kategori Pengeluaran Terbesar</div>
                @if ($dashboard['top_expense_category'])
                    <div class="fw-bold mt-1">{{ $dashboard['top_expense_category']['name'] }}</div>
                    <div class="small text-danger tabular-nums">
                        {{ \App\Support\MoneyFormatter::rupiah($dashboard['top_expense_category']['total']) }}
                        ({{ $dashboard['top_expense_category']['percentage'] }}%)
                    </div>
                @else
                    <div class="fw-semibold text-secondary mt-1">Belum ada pengeluaran</div>
                @endif
            </div>
            <span class="ff-stat-icon is-expense">
                <i data-lucide="flame" style="width:19px;height:19px;"></i>
            </span>
        </div>
    </div>

    <div class="col-md-6 col-xl-3">
        <div class="ff-card p-3 h-100 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-secondary small">Persentase Tabungan</div>
                <div class="fw-bold fs-5 tabular-nums mt-1 {{ $stats['savings_rate'] >= 20 ? 'text-success' : 'text-warning' }}">
                    {{ $stats['savings_rate'] }}%
                </div>
                <div class="small text-secondary">Target ideal &ge; 20% dari pemasukan</div>
            </div>
            <span class="ff-stat-icon is-income">
                <i data-lucide="percent" style="width:19px;height:19px;"></i>
            </span>
        </div>
    </div>

    <div class="col-md-6 col-xl-3">
        <div class="ff-card p-3 h-100 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-secondary small">Persentase Pengeluaran</div>
                <div class="fw-bold fs-5 tabular-nums mt-1 {{ $stats['expense_rate'] > 85 ? 'text-danger' : '' }}">
                    {{ $stats['expense_rate'] }}%
                </div>
                <div class="small text-secondary">Rasio pengeluaran terhadap pemasukan</div>
            </div>
            <span class="ff-stat-icon is-warning">
                <i data-lucide="gauge" style="width:19px;height:19px;"></i>
            </span>
        </div>
    </div>

    <div class="col-md-6 col-xl-3">
        <div class="ff-card p-3 h-100 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-secondary small">Rata-rata Pengeluaran Harian</div>
                <div class="fw-bold fs-5 tabular-nums mt-1">
                    {{ \App\Support\MoneyFormatter::rupiah($stats['daily_expense_avg']) }}
                </div>
                <div class="small text-secondary">Per hari di {{ $dashboard['period_label'] }}</div>
            </div>
            <span class="ff-stat-icon is-balance">
                <i data-lucide="calendar-clock" style="width:19px;height:19px;"></i>
            </span>
        </div>
    </div>
</div>

{{-- 4 Interactive Chart.js Visualizations --}}
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="ff-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Pemasukan & Pengeluaran ({{ $dashboard['year'] }})</h2>
                    <div class="small text-secondary">Perbandingan bulanan sepanjang tahun {{ $dashboard['year'] }}</div>
                </div>
                <span class="ff-badge ff-badge-transfer">Tahunan</span>
            </div>
            <div class="ff-chart-box">
                <canvas id="chartIncomeExpense"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="ff-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Pengeluaran per Kategori</h2>
                    <div class="small text-secondary">{{ $dashboard['period_label'] }}</div>
                </div>
            </div>
            @if (count($dashboard['charts']['expense_category']['data']) > 0)
                <div class="ff-chart-box">
                    <canvas id="chartExpenseCategory"></canvas>
                </div>
            @else
                <div class="ff-empty-state py-5">
                    <span class="ff-empty-icon"><i data-lucide="pie-chart"></i></span>
                    <div class="fw-semibold">Belum Ada Data Pengeluaran</div>
                    <div class="small text-secondary">Catat pengeluaran pada periode ini untuk melihat grafik kategori.</div>
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-6">
        <div class="ff-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Perkembangan Saldo ({{ $dashboard['year'] }})</h2>
                    <div class="small text-secondary">Akumulasi saldo akhir tiap bulan</div>
                </div>
                <span class="ff-badge ff-badge-income">Kumulatif</span>
            </div>
            <div class="ff-chart-box">
                <canvas id="chartBalanceProgression"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="ff-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Arus Kas Harian ({{ $dashboard['period_label'] }})</h2>
                    <div class="small text-secondary">Pemasukan, pengeluaran, dan arus kas bersih harian</div>
                </div>
            </div>
            <div class="ff-chart-box">
                <canvas id="chartCashFlow"></canvas>
            </div>
        </div>
    </div>
</div>

{{-- Recent Transactions & Budget/Savings Snapshot --}}
<div class="row g-4">
    <div class="col-xl-7">
        <div class="ff-card overflow-hidden h-100">
            <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="h6 fw-bold mb-0">Transaksi Terbaru</h2>
                    <div class="small text-secondary">8 aktivitas keuangan terakhir</div>
                </div>
                <a href="{{ route('transactions.index') }}" class="btn btn-outline-primary btn-sm">Lihat Semua</a>
            </div>
            @if ($dashboard['recent_transactions']->isEmpty())
                <div class="ff-empty-state">
                    <span class="ff-empty-icon"><i data-lucide="receipt"></i></span>
                    <div class="fw-semibold">Belum Ada Transaksi</div>
                    <p class="small text-secondary mb-3">Mulai catat pemasukan atau pengeluaran pertama Anda.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table ff-table">
                        <thead>
                            <tr>
                                <th>Transaksi</th>
                                <th>Rekening</th>
                                <th>Tanggal</th>
                                <th class="text-end">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($dashboard['recent_transactions'] as $tx)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            @if ($tx->type === 'transfer')
                                                <span class="ff-icon-chip" style="background:#2563eb;width:34px;height:34px;">
                                                    <i data-lucide="arrow-left-right" style="width:16px;height:16px;"></i>
                                                </span>
                                            @else
                                                <span class="ff-icon-chip" style="background:{{ $tx->category?->color ?? '#1e3a8a' }};width:34px;height:34px;">
                                                    <i data-lucide="{{ $tx->category?->icon ?? 'tag' }}" style="width:16px;height:16px;"></i>
                                                </span>
                                            @endif
                                            <div>
                                                <a href="{{ route('transactions.show', $tx) }}" class="fw-semibold text-decoration-none text-body">
                                                    {{ $tx->title }}
                                                </a>
                                                <div class="small text-secondary">
                                                    {{ $tx->type === 'transfer' ? 'Transfer Antar Rekening' : ($tx->category?->name ?? '-') }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="small">
                                        {{ $tx->account?->name }}
                                        @if ($tx->type === 'transfer' && $tx->destinationAccount)
                                            <span class="text-secondary">&rarr;</span> {{ $tx->destinationAccount->name }}
                                        @endif
                                    </td>
                                    <td class="small text-secondary">{{ $tx->transaction_date->format('d M Y') }}</td>
                                    <td class="text-end fw-bold tabular-nums {{ $tx->type === 'income' ? 'text-success' : ($tx->type === 'expense' ? 'text-danger' : 'text-primary') }}">
                                        {{ $tx->type === 'income' ? '+' : ($tx->type === 'expense' ? '-' : '') }}{{ \App\Support\MoneyFormatter::rupiah($tx->amount) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="col-xl-5 d-flex flex-column gap-4">
        {{-- Budget Snapshot --}}
        <div class="ff-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Status Anggaran Bulan Ini</h2>
                    <div class="small text-secondary">{{ $dashboard['period_label'] }}</div>
                </div>
                <a href="{{ route('budgets.index') }}" class="btn btn-outline-primary btn-sm">Kelola</a>
            </div>
            @if ($dashboard['budget_items']->isEmpty())
                <div class="text-secondary small">Belum ada anggaran untuk periode ini.</div>
            @else
                <div class="d-flex flex-column gap-3">
                    @foreach ($dashboard['budget_items'] as $item)
                        @php $b = $item['budget']; @endphp
                        <div>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold">{{ $b->category?->name }}</span>
                                <span class="tabular-nums">
                                    <strong>{{ \App\Support\MoneyFormatter::rupiah($item['spent_amount']) }}</strong>
                                    / {{ \App\Support\MoneyFormatter::rupiah($item['total_amount']) }}
                                    <span class="badge bg-{{ $item['progress_color'] }} ms-1">{{ $item['usage_percentage'] }}%</span>
                                </span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-{{ $item['progress_color'] }}" style="width: {{ $item['bar_width'] }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Savings Goals Snapshot --}}
        <div class="ff-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Target Tabungan</h2>
                    <div class="small text-secondary">Progress pencapaian dana</div>
                </div>
                <a href="{{ route('savings.index') }}" class="btn btn-outline-primary btn-sm">Lihat Semua</a>
            </div>
            @if ($dashboard['savings_goals']->isEmpty())
                <div class="text-secondary small">Belum ada target tabungan dibuat.</div>
            @else
                <div class="d-flex flex-column gap-3">
                    @foreach ($dashboard['savings_goals'] as $goal)
                        <div>
                            <div class="d-flex justify-content-between small mb-1">
                                <a href="{{ route('savings.show', $goal) }}" class="fw-semibold text-decoration-none text-body">{{ $goal->name }}</a>
                                <span class="tabular-nums text-secondary">
                                    {{ $goal->progress_percentage }}%
                                </span>
                            </div>
                            <div class="progress mb-1" style="height: 8px;">
                                <div class="progress-bar" style="width: {{ $goal->progress_percentage }}%; background-color: {{ $goal->color }};"></div>
                            </div>
                            <div class="d-flex justify-content-between text-secondary" style="font-size: 0.76rem;">
                                <span>Terkumpul: {{ \App\Support\MoneyFormatter::rupiah($goal->current_amount) }}</span>
                                <span>Target: {{ \App\Support\MoneyFormatter::rupiah($goal->target_amount) }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('modals')
    @include('partials.transaction-modal')
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const chartPayload = @json($dashboard['charts']);
    const chartInstances = {};

    function renderCharts() {
        const theme = window.FinFlow.getChartColors();

        Object.values(chartInstances).forEach((chart) => chart && chart.destroy());

        // 1. Income vs Expense
        const ctxIE = document.getElementById('chartIncomeExpense');
        if (ctxIE) {
            chartInstances.incomeExpense = new Chart(ctxIE, {
                type: 'bar',
                data: {
                    labels: chartPayload.income_expense.labels,
                    datasets: [
                        {
                            label: 'Pemasukan',
                            data: chartPayload.income_expense.income,
                            backgroundColor: '#10b981',
                            borderRadius: 6,
                        },
                        {
                            label: 'Pengeluaran',
                            data: chartPayload.income_expense.expense,
                            backgroundColor: '#ef4444',
                            borderRadius: 6,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { labels: { color: theme.text } },
                        tooltip: {
                            backgroundColor: theme.tooltipBg,
                            callbacks: {
                                label: (ctx) => `${ctx.dataset.label}: ${window.FinFlow.formatRupiah(ctx.raw)}`
                            }
                        }
                    },
                    scales: {
                        x: { ticks: { color: theme.text }, grid: { display: false } },
                        y: {
                            ticks: {
                                color: theme.text,
                                callback: (v) => window.FinFlow.formatRupiah(v)
                            },
                            grid: { color: theme.grid }
                        }
                    }
                }
            });
        }

        // 2. Expense by Category
        const ctxCat = document.getElementById('chartExpenseCategory');
        if (ctxCat && chartPayload.expense_category.data.length > 0) {
            chartInstances.expenseCategory = new Chart(ctxCat, {
                type: 'doughnut',
                data: {
                    labels: chartPayload.expense_category.labels,
                    datasets: [{
                        data: chartPayload.expense_category.data,
                        backgroundColor: chartPayload.expense_category.colors,
                        borderWidth: 2,
                        borderColor: 'transparent',
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '64%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { color: theme.text, boxWidth: 12, padding: 12 }
                        },
                        tooltip: {
                            backgroundColor: theme.tooltipBg,
                            callbacks: {
                                label: (ctx) => `${ctx.label}: ${window.FinFlow.formatRupiah(ctx.raw)}`
                            }
                        }
                    }
                }
            });
        }

        // 3. Balance Progression
        const ctxBal = document.getElementById('chartBalanceProgression');
        if (ctxBal) {
            chartInstances.balanceProgression = new Chart(ctxBal, {
                type: 'line',
                data: {
                    labels: chartPayload.balance_progression.labels,
                    datasets: [{
                        label: 'Total Saldo',
                        data: chartPayload.balance_progression.data,
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.14)',
                        fill: true,
                        tension: 0.35,
                        pointRadius: 3,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { labels: { color: theme.text } },
                        tooltip: {
                            backgroundColor: theme.tooltipBg,
                            callbacks: {
                                label: (ctx) => `Saldo: ${window.FinFlow.formatRupiah(ctx.raw)}`
                            }
                        }
                    },
                    scales: {
                        x: { ticks: { color: theme.text }, grid: { display: false } },
                        y: {
                            ticks: {
                                color: theme.text,
                                callback: (v) => window.FinFlow.formatRupiah(v)
                            },
                            grid: { color: theme.grid }
                        }
                    }
                }
            });
        }

        // 4. Daily Cash Flow
        const ctxCF = document.getElementById('chartCashFlow');
        if (ctxCF) {
            chartInstances.cashFlow = new Chart(ctxCF, {
                type: 'line',
                data: {
                    labels: chartPayload.cash_flow.labels,
                    datasets: [
                        {
                            label: 'Pemasukan',
                            data: chartPayload.cash_flow.income,
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.1)',
                            tension: 0.3,
                            pointRadius: 2,
                        },
                        {
                            label: 'Pengeluaran',
                            data: chartPayload.cash_flow.expense,
                            borderColor: '#ef4444',
                            backgroundColor: 'rgba(239, 68, 68, 0.1)',
                            tension: 0.3,
                            pointRadius: 2,
                        },
                        {
                            label: 'Arus Kas Bersih',
                            data: chartPayload.cash_flow.net,
                            borderColor: '#1e3a8a',
                            borderDash: [4, 4],
                            tension: 0.3,
                            pointRadius: 2,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { labels: { color: theme.text } },
                        tooltip: {
                            backgroundColor: theme.tooltipBg,
                            callbacks: {
                                label: (ctx) => `${ctx.dataset.label}: ${window.FinFlow.formatRupiah(ctx.raw)}`
                            }
                        }
                    },
                    scales: {
                        x: { ticks: { color: theme.text }, grid: { display: false } },
                        y: {
                            ticks: {
                                color: theme.text,
                                callback: (v) => window.FinFlow.formatRupiah(v)
                            },
                            grid: { color: theme.grid }
                        }
                    }
                }
            });
        }
    }

    renderCharts();
    document.addEventListener('finflow:theme-changed', renderCharts);
});
</script>
@endpush
