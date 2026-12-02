@extends('layouts.app')

@section('title', 'Laporan Keuangan')
@section('page_title', 'Laporan Keuangan')
@section('page_subtitle', $report['period_label'])

@section('topbar_actions')
    @php
        $exportParams = [
            'filter_type' => $filterType,
            'month' => $month,
            'year' => $year,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];
    @endphp
    <div class="d-flex gap-2 no-print">
        <a href="{{ route('reports.export.pdf', $exportParams) }}" class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1" data-no-loading>
            <i data-lucide="file-text" style="width:15px;height:15px;"></i>
            <span class="d-none d-sm-inline">Export PDF</span>
        </a>
        <a href="{{ route('reports.export.excel', $exportParams) }}" class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1" data-no-loading>
            <i data-lucide="file-spreadsheet" style="width:15px;height:15px;"></i>
            <span class="d-none d-sm-inline">Export Excel</span>
        </a>
        <button type="button" onclick="window.print()" class="btn btn-navy btn-sm d-inline-flex align-items-center gap-1">
            <i data-lucide="printer" style="width:15px;height:15px;"></i>
            <span class="d-none d-sm-inline">Cetak</span>
        </button>
    </div>
@endsection

@section('content')
@php
    $summary = $report['summary'];
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
@endphp

{{-- Filter Bar --}}
<div class="ff-card p-3 mb-4 no-print">
    <form method="GET" action="{{ route('reports.index') }}" class="row g-2 align-items-end" data-no-loading>
        <div class="col-6 col-md-2">
            <label for="reportFilterType" class="form-label small fw-semibold mb-1">Jenis Laporan</label>
            <select name="filter_type" id="reportFilterType" class="form-select form-select-sm">
                <option value="daily" {{ $filterType === 'daily' ? 'selected' : '' }}>Harian</option>
                <option value="weekly" {{ $filterType === 'weekly' ? 'selected' : '' }}>Mingguan</option>
                <option value="monthly" {{ $filterType === 'monthly' ? 'selected' : '' }}>Bulanan</option>
                <option value="yearly" {{ $filterType === 'yearly' ? 'selected' : '' }}>Tahunan</option>
                <option value="custom" {{ $filterType === 'custom' ? 'selected' : '' }}>Rentang Tanggal</option>
            </select>
        </div>

        <div class="col-6 col-md-2" id="reportMonthWrap">
            <label class="form-label small fw-semibold mb-1">Bulan</label>
            <select name="month" class="form-select form-select-sm">
                @foreach ($months as $num => $label)
                    <option value="{{ $num }}" {{ $month === $num ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-6 col-md-2" id="reportYearWrap">
            <label class="form-label small fw-semibold mb-1">Tahun</label>
            <select name="year" class="form-select form-select-sm">
                @for ($y = now()->year + 1; $y >= now()->year - 5; $y--)
                    <option value="{{ $y }}" {{ $year === $y ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
        </div>

        <div class="col-6 col-md-2" id="reportDateFromWrap">
            <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
            <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control form-control-sm">
        </div>

        <div class="col-6 col-md-2" id="reportDateToWrap">
            <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
            <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control form-control-sm">
        </div>

        <div class="col-auto">
            <button type="submit" class="btn btn-navy btn-sm px-3">Tampilkan Laporan</button>
        </div>
    </form>
</div>

{{-- Report Summary Cards --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="ff-card p-3 h-100">
            <div class="small text-secondary">Total Pemasukan</div>
            <div class="fs-5 fw-bold tabular-nums text-success mt-1">{{ \App\Support\MoneyFormatter::rupiah($summary['total_income']) }}</div>
            <div class="small text-secondary mt-1">
                Periode sebelumnya: {{ \App\Support\MoneyFormatter::rupiah($summary['prev_income']) }}
                (<span class="{{ $summary['income_change_pct'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $summary['income_change_pct'] >= 0 ? '+' : '' }}{{ $summary['income_change_pct'] }}%</span>)
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="ff-card p-3 h-100">
            <div class="small text-secondary">Total Pengeluaran</div>
            <div class="fs-5 fw-bold tabular-nums text-danger mt-1">{{ \App\Support\MoneyFormatter::rupiah($summary['total_expense']) }}</div>
            <div class="small text-secondary mt-1">
                Periode sebelumnya: {{ \App\Support\MoneyFormatter::rupiah($summary['prev_expense']) }}
                (<span class="{{ $summary['expense_change_pct'] <= 0 ? 'text-success' : 'text-danger' }}">{{ $summary['expense_change_pct'] >= 0 ? '+' : '' }}{{ $summary['expense_change_pct'] }}%</span>)
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="ff-card p-3 h-100">
            <div class="small text-secondary">Saldo Bersih</div>
            <div class="fs-5 fw-bold tabular-nums {{ $summary['net_balance'] >= 0 ? 'text-primary' : 'text-danger' }} mt-1">
                {{ \App\Support\MoneyFormatter::rupiah($summary['net_balance']) }}
            </div>
            <div class="small text-secondary mt-1">Rasio tabungan: <strong>{{ $summary['savings_rate'] }}%</strong></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="ff-card p-3 h-100">
            <div class="small text-secondary">Rata-rata Pengeluaran Harian</div>
            <div class="fs-5 fw-bold tabular-nums mt-1">{{ \App\Support\MoneyFormatter::rupiah($summary['daily_expense_avg']) }}</div>
            <div class="small text-secondary mt-1">Rentang {{ $report['days_count'] }} hari &middot; {{ $summary['transaction_count'] }} transaksi</div>
        </div>
    </div>
</div>

{{-- Chart & Category Breakdown --}}
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="ff-card p-4 h-100">
            <h2 class="h6 fw-bold mb-1">Grafik Pemasukan & Pengeluaran</h2>
            <div class="small text-secondary mb-3">{{ $report['period_label'] }}</div>
            <div class="ff-chart-box">
                <canvas id="reportChart"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="ff-card p-4 h-100">
            <h2 class="h6 fw-bold mb-1">Pengeluaran per Kategori</h2>
            <div class="small text-secondary mb-3">Distribusi pengeluaran pada periode terpilih</div>

            @if ($report['expense_by_category']->isEmpty())
                <div class="text-secondary small py-4 text-center">Belum ada pengeluaran pada periode ini.</div>
            @else
                <div class="d-flex flex-column gap-3">
                    @foreach ($report['expense_by_category'] as $cat)
                        <div>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold">{{ $cat['name'] }} ({{ $cat['count'] }}x)</span>
                                <span class="tabular-nums">
                                    <strong>{{ \App\Support\MoneyFormatter::rupiah($cat['total']) }}</strong>
                                    <span class="text-secondary">({{ $cat['percentage'] }}%)</span>
                                </span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar" style="width: {{ $cat['percentage'] }}%; background-color: {{ $cat['color'] }};"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Full Transaction History in Report --}}
<div class="ff-card overflow-hidden">
    <div class="p-4 border-bottom">
        <h2 class="h6 fw-bold mb-0">Riwayat Transaksi ({{ $report['transactions']->count() }})</h2>
    </div>

    @if ($report['transactions']->isEmpty())
        <div class="ff-empty-state">
            <span class="ff-empty-icon"><i data-lucide="file-search"></i></span>
            <div class="fw-semibold">Tidak Ada Transaksi pada Periode Ini</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table ff-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Nama Transaksi</th>
                        <th>Jenis</th>
                        <th>Kategori</th>
                        <th>Rekening</th>
                        <th class="text-end">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['transactions'] as $tx)
                        <tr>
                            <td class="small text-secondary">{{ $tx->transaction_date->format('d M Y') }}</td>
                            <td class="fw-semibold small">{{ $tx->title }}</td>
                            <td>
                                <span class="ff-badge {{ $tx->type === 'income' ? 'ff-badge-income' : ($tx->type === 'expense' ? 'ff-badge-expense' : 'ff-badge-transfer') }}">
                                    {{ $tx->type_label }}
                                </span>
                            </td>
                            <td class="small">{{ $tx->type === 'transfer' ? 'Transfer' : ($tx->category?->name ?? '-') }}</td>
                            <td class="small">
                                {{ $tx->account?->name }}
                                @if ($tx->type === 'transfer' && $tx->destinationAccount)
                                    &rarr; {{ $tx->destinationAccount->name }}
                                @endif
                            </td>
                            <td class="text-end fw-bold tabular-nums {{ $tx->type === 'income' ? 'text-success' : ($tx->type === 'expense' ? 'text-danger' : 'text-primary') }}">
                                {{ \App\Support\MoneyFormatter::rupiah($tx->amount) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const filterType = document.getElementById('reportFilterType');
    const monthWrap = document.getElementById('reportMonthWrap');
    const yearWrap = document.getElementById('reportYearWrap');
    const fromWrap = document.getElementById('reportDateFromWrap');
    const toWrap = document.getElementById('reportDateToWrap');

    function syncReportFilter() {
        const v = filterType.value;
        monthWrap.classList.toggle('d-none', v !== 'monthly');
        yearWrap.classList.toggle('d-none', v !== 'monthly' && v !== 'yearly');
        fromWrap.classList.toggle('d-none', !['daily', 'weekly', 'custom'].includes(v));
        toWrap.classList.toggle('d-none', v !== 'custom');
    }

    filterType?.addEventListener('change', syncReportFilter);
    syncReportFilter();

    const series = @json($report['chart_series']);
    let reportChartInstance = null;

    function drawReportChart() {
        const ctx = document.getElementById('reportChart');
        if (!ctx) return;
        const theme = window.FinFlow.getChartColors();
        if (reportChartInstance) reportChartInstance.destroy();

        reportChartInstance = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: series.labels,
                datasets: [
                    { label: 'Pemasukan', data: series.income, backgroundColor: '#10b981', borderRadius: 5 },
                    { label: 'Pengeluaran', data: series.expense, backgroundColor: '#ef4444', borderRadius: 5 },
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
                            label: (c) => `${c.dataset.label}: ${window.FinFlow.formatRupiah(c.raw)}`
                        }
                    }
                },
                scales: {
                    x: { ticks: { color: theme.text }, grid: { display: false } },
                    y: {
                        ticks: { color: theme.text, callback: (v) => window.FinFlow.formatRupiah(v) },
                        grid: { color: theme.grid }
                    }
                }
            }
        });
    }

    drawReportChart();
    document.addEventListener('finflow:theme-changed', drawReportChart);
});
</script>
@endpush
