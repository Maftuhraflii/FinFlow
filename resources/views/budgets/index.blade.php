@extends('layouts.app')

@section('title', 'Manajemen Anggaran')
@section('page_title', 'Manajemen Anggaran (Budgeting)')
@section('page_subtitle', 'Kendalikan batas pengeluaran setiap kategori dengan peringatan otomatis')

@section('topbar_actions')
    <button type="button"
            class="btn btn-navy btn-sm d-inline-flex align-items-center gap-1 px-3"
            data-bs-toggle="modal"
            data-bs-target="#budgetFormModal"
            data-budget-modal="create"
            data-store-url="{{ route('budgets.store') }}">
        <i data-lucide="plus" style="width:16px;height:16px;"></i>
        <span>Tambah Anggaran</span>
    </button>
@endsection

@section('content')
@php
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
@endphp

@if ($overBudgetCount > 0 || $warningCount > 0)
    <div class="alert {{ $overBudgetCount > 0 ? 'alert-danger' : 'alert-warning' }} border-0 shadow-sm mb-4 d-flex align-items-center gap-3">
        <i data-lucide="alert-triangle" style="width:22px;height:22px;" class="flex-shrink-0"></i>
        <div class="small">
            <strong>Peringatan Anggaran:</strong>
            @if ($overBudgetCount > 0)
                Terdapat <strong>{{ $overBudgetCount }}</strong> kategori yang telah mencapai atau melebihi batas anggaran (100%+).
            @endif
            @if ($warningCount > 0)
                Terdapat <strong>{{ $warningCount }}</strong> kategori yang mendekati batas anggaran (80%–99%).
            @endif
        </div>
    </div>
@endif

{{-- Summary Cards --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="ff-card p-3">
            <div class="small text-secondary">Total Anggaran</div>
            <div class="fs-5 fw-bold tabular-nums text-primary mt-1">{{ \App\Support\MoneyFormatter::rupiah($totalBudget) }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="ff-card p-3">
            <div class="small text-secondary">Total Terpakai</div>
            <div class="fs-5 fw-bold tabular-nums text-danger mt-1">{{ \App\Support\MoneyFormatter::rupiah($totalSpent) }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="ff-card p-3">
            <div class="small text-secondary">Sisa Anggaran</div>
            <div class="fs-5 fw-bold tabular-nums {{ $totalRemaining < 0 ? 'text-danger' : 'text-success' }} mt-1">{{ \App\Support\MoneyFormatter::rupiah($totalRemaining) }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="ff-card p-3">
            <div class="small text-secondary">Persentase Penggunaan</div>
            <div class="fs-5 fw-bold tabular-nums mt-1">{{ $overallPercentage }}%</div>
        </div>
    </div>
</div>

{{-- Filter Bar --}}
<div class="ff-card p-3 mb-4">
    <form method="GET" action="{{ route('budgets.index') }}" class="row g-2 align-items-center" data-no-loading>
        <div class="col-auto">
            <span class="small fw-semibold text-secondary">Periode Anggaran:</span>
        </div>
        <div class="col-6 col-md-2">
            <select name="month" class="form-select form-select-sm">
                @foreach ($months as $num => $label)
                    <option value="{{ $num }}" {{ $month === $num ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <select name="year" class="form-select form-select-sm">
                @for ($y = now()->year + 1; $y >= now()->year - 5; $y--)
                    <option value="{{ $y }}" {{ $year === $y ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-navy btn-sm px-3">Filter</button>
            <a href="{{ route('budgets.index', ['all' => 1]) }}" class="btn btn-outline-secondary btn-sm {{ $showAll ? 'active' : '' }}">Semua Periode</a>
        </div>
    </form>
</div>

@if ($budgets->isEmpty())
    <div class="ff-card ff-empty-state">
        <span class="ff-empty-icon"><i data-lucide="pie-chart"></i></span>
        <h2 class="h6 fw-bold">Belum Ada Anggaran untuk Periode Ini</h2>
        <p class="small text-secondary mb-3">Tetapkan batas pengeluaran per kategori agar keuangan tetap terkendali.</p>
        <button type="button" class="btn btn-navy btn-sm px-3" data-bs-toggle="modal" data-bs-target="#budgetFormModal" data-budget-modal="create" data-store-url="{{ route('budgets.store') }}">
            Buat Anggaran Pertama
        </button>
    </div>
@else
    <div class="row g-4">
        @foreach ($budgets as $item)
            @php $b = $item['budget']; @endphp
            <div class="col-md-6 col-xl-4">
                <div class="ff-card ff-card-hover p-4 h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="ff-icon-chip" style="background:{{ $b->category?->color ?? '#1e3a8a' }};">
                                <i data-lucide="{{ $b->category?->icon ?? 'tag' }}" style="width:18px;height:18px;"></i>
                            </span>
                            <div>
                                <h2 class="h6 fw-bold mb-0">{{ $b->category?->name }}</h2>
                                <div class="small text-secondary">
                                    {{ $b->period_label }} &middot; {{ $b->start_date->format('d M') }} – {{ $b->end_date->format('d M Y') }}
                                </div>
                            </div>
                        </div>
                        <span class="badge text-bg-{{ $item['progress_color'] }}">{{ $item['status_label'] }}</span>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-secondary">Terpakai</span>
                            <span class="fw-bold tabular-nums">{{ $item['usage_percentage'] }}%</span>
                        </div>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar bg-{{ $item['progress_color'] }}" style="width: {{ $item['bar_width'] }}%"></div>
                        </div>
                    </div>

                    <div class="row g-2 small mb-3">
                        <div class="col-4">
                            <div class="text-secondary">Anggaran</div>
                            <div class="fw-bold tabular-nums">{{ \App\Support\MoneyFormatter::rupiah($item['total_amount']) }}</div>
                        </div>
                        <div class="col-4">
                            <div class="text-secondary">Terpakai</div>
                            <div class="fw-bold tabular-nums text-danger">{{ \App\Support\MoneyFormatter::rupiah($item['spent_amount']) }}</div>
                        </div>
                        <div class="col-4">
                            <div class="text-secondary">Sisa</div>
                            <div class="fw-bold tabular-nums {{ $item['remaining_amount'] < 0 ? 'text-danger' : 'text-success' }}">
                                {{ \App\Support\MoneyFormatter::rupiah($item['remaining_amount']) }}
                            </div>
                        </div>
                    </div>

                    @if ($b->notes)
                        <p class="small text-secondary mb-3">{{ $b->notes }}</p>
                    @endif

                    <div class="mt-auto pt-3 border-top d-flex justify-content-end gap-2">
                        <button type="button"
                                class="btn btn-sm btn-outline-primary"
                                data-bs-toggle="modal"
                                data-bs-target="#budgetFormModal"
                                data-budget-modal="edit"
                                data-update-url="{{ route('budgets.update', $b) }}"
                                data-category-id="{{ $b->category_id }}"
                                data-amount="{{ (float) $b->amount }}"
                                data-period-type="{{ $b->period_type }}"
                                data-month="{{ $b->month }}"
                                data-year="{{ $b->year }}"
                                data-start-date="{{ $b->start_date->format('Y-m-d') }}"
                                data-end-date="{{ $b->end_date->format('Y-m-d') }}"
                                data-notes="{{ $b->notes }}">
                            <i data-lucide="pencil" class="me-1" style="width:14px;height:14px;"></i>
                            Edit
                        </button>
                        <button type="button"
                                class="btn btn-sm btn-outline-danger"
                                data-confirm-delete
                                data-action="{{ route('budgets.destroy', $b) }}"
                                data-message="Hapus anggaran kategori '{{ $b->category?->name }}'?">
                            <i data-lucide="trash-2" class="me-1" style="width:14px;height:14px;"></i>
                            Hapus
                        </button>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection

@push('modals')
<div class="modal fade" id="budgetFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form id="budgetModalForm" method="POST" action="{{ route('budgets.store') }}">
                @csrf
                <input type="hidden" name="_method" id="budgetModalMethod" value="POST">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="budgetModalTitle">Tambah Anggaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="budgetCategory" class="form-label fw-semibold small">Kategori Pengeluaran</label>
                            <select name="category_id" id="budgetCategory" class="form-select" required>
                                <option value="">-- Pilih Kategori --</option>
                                @foreach ($expenseCategories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="budgetAmount" class="form-label fw-semibold small">Nominal Anggaran (Rp)</label>
                            <input type="number" step="0.01" min="1" name="amount" id="budgetAmount" class="form-control tabular-nums" placeholder="1000000" required>
                        </div>

                        <div class="col-md-6">
                            <label for="budgetPeriodType" class="form-label fw-semibold small">Jenis Periode</label>
                            <select name="period_type" id="budgetPeriodType" class="form-select" required>
                                <option value="monthly">Bulanan</option>
                                <option value="weekly">Mingguan</option>
                                <option value="yearly">Tahunan</option>
                                <option value="custom">Rentang Kustom</option>
                            </select>
                        </div>

                        <div class="col-md-6" id="budgetMonthGroup">
                            <label for="budgetMonth" class="form-label fw-semibold small">Bulan</label>
                            <select name="month" id="budgetMonth" class="form-select">
                                @foreach ($months as $num => $label)
                                    <option value="{{ $num }}" {{ $month === $num ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6" id="budgetYearGroup">
                            <label for="budgetYear" class="form-label fw-semibold small">Tahun</label>
                            <input type="number" name="year" id="budgetYear" class="form-control" value="{{ $year }}" min="2000" max="2100">
                        </div>

                        <div class="col-md-6 d-none" id="budgetStartGroup">
                            <label for="budgetStartDate" class="form-label fw-semibold small">Tanggal Mulai</label>
                            <input type="date" name="start_date" id="budgetStartDate" class="form-control" value="{{ now()->startOfMonth()->toDateString() }}">
                        </div>

                        <div class="col-md-6 d-none" id="budgetEndGroup">
                            <label for="budgetEndDate" class="form-label fw-semibold small">Tanggal Selesai</label>
                            <input type="date" name="end_date" id="budgetEndDate" class="form-control" value="{{ now()->endOfMonth()->toDateString() }}">
                        </div>

                        <div class="col-12">
                            <label for="budgetNotes" class="form-label fw-semibold small">Catatan (Opsional)</label>
                            <textarea name="notes" id="budgetNotes" rows="2" class="form-control" placeholder="Keterangan anggaran..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-navy px-4">Simpan Anggaran</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endpush

@push('scripts')
<script>
(function () {
    const periodSelect = document.getElementById('budgetPeriodType');
    const monthGroup = document.getElementById('budgetMonthGroup');
    const yearGroup = document.getElementById('budgetYearGroup');
    const startGroup = document.getElementById('budgetStartGroup');
    const endGroup = document.getElementById('budgetEndGroup');

    function syncBudgetPeriod() {
        const p = periodSelect.value;
        monthGroup.classList.toggle('d-none', p !== 'monthly');
        yearGroup.classList.toggle('d-none', p !== 'monthly' && p !== 'yearly');
        startGroup.classList.toggle('d-none', p !== 'weekly' && p !== 'custom');
        endGroup.classList.toggle('d-none', p !== 'custom');
    }

    periodSelect?.addEventListener('change', syncBudgetPeriod);

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-budget-modal]');
        if (!btn) return;
        const form = document.getElementById('budgetModalForm');
        const method = document.getElementById('budgetModalMethod');
        const title = document.getElementById('budgetModalTitle');

        if (btn.getAttribute('data-budget-modal') === 'create') {
            title.textContent = 'Tambah Anggaran Baru';
            form.action = btn.getAttribute('data-store-url');
            method.value = 'POST';
            form.reset();
            periodSelect.value = 'monthly';
            document.getElementById('budgetMonth').value = '{{ $month }}';
            document.getElementById('budgetYear').value = '{{ $year }}';
        } else {
            title.textContent = 'Edit Anggaran';
            form.action = btn.getAttribute('data-update-url');
            method.value = 'PUT';
            document.getElementById('budgetCategory').value = btn.getAttribute('data-category-id') || '';
            document.getElementById('budgetAmount').value = btn.getAttribute('data-amount') || '';
            periodSelect.value = btn.getAttribute('data-period-type') || 'monthly';
            document.getElementById('budgetMonth').value = btn.getAttribute('data-month') || '{{ $month }}';
            document.getElementById('budgetYear').value = btn.getAttribute('data-year') || '{{ $year }}';
            document.getElementById('budgetStartDate').value = btn.getAttribute('data-start-date') || '';
            document.getElementById('budgetEndDate').value = btn.getAttribute('data-end-date') || '';
            document.getElementById('budgetNotes').value = btn.getAttribute('data-notes') || '';
        }
        syncBudgetPeriod();
    });

    syncBudgetPeriod();
})();
</script>
@endpush
