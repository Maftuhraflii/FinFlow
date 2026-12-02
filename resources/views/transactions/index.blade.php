@extends('layouts.app')

@php
    $pageTitle = match ($forcedType) {
        'income' => 'Daftar Pemasukan',
        'expense' => 'Daftar Pengeluaran',
        default => 'Manajemen Transaksi',
    };
    $defaultCreateType = $forcedType ?: 'expense';
    $listRoute = match ($forcedType) {
        'income' => route('transactions.income'),
        'expense' => route('transactions.expense'),
        default => route('transactions.index'),
    };
@endphp

@section('title', $pageTitle)
@section('page_title', $pageTitle)
@section('page_subtitle', 'Pencatatan pemasukan, pengeluaran, dan transfer antar rekening secara akurat')

@section('topbar_actions')
    <button type="button"
            class="btn btn-navy btn-sm d-inline-flex align-items-center gap-1 px-3"
            data-bs-toggle="modal"
            data-bs-target="#transactionFormModal"
            data-tx-modal="create"
            data-default-type="{{ $defaultCreateType }}"
            data-store-url="{{ route('transactions.store') }}">
        <i data-lucide="plus" style="width:16px;height:16px;"></i>
        <span>Tambah {{ $forcedType === 'income' ? 'Pemasukan' : ($forcedType === 'expense' ? 'Pengeluaran' : 'Transaksi') }}</span>
    </button>
@endsection

@section('content')
{{-- Summary Strip --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="ff-card p-3">
            <div class="small text-secondary">Total Transaksi</div>
            <div class="fs-5 fw-bold tabular-nums mt-1">{{ number_format($filteredCount) }}</div>
        </div>
    </div>
    @if ($forcedType !== 'expense')
        <div class="col-sm-6 col-xl-3">
            <div class="ff-card p-3">
                <div class="small text-secondary">Total Pemasukan</div>
                <div class="fs-5 fw-bold tabular-nums text-success mt-1">{{ \App\Support\MoneyFormatter::rupiah($filteredIncome) }}</div>
            </div>
        </div>
    @endif
    @if ($forcedType !== 'income')
        <div class="col-sm-6 col-xl-3">
            <div class="ff-card p-3">
                <div class="small text-secondary">Total Pengeluaran</div>
                <div class="fs-5 fw-bold tabular-nums text-danger mt-1">{{ \App\Support\MoneyFormatter::rupiah($filteredExpense) }}</div>
            </div>
        </div>
    @endif
    @if (!$forcedType)
        <div class="col-sm-6 col-xl-3">
            <div class="ff-card p-3">
                <div class="small text-secondary">Volume Transfer</div>
                <div class="fs-5 fw-bold tabular-nums text-primary mt-1">{{ \App\Support\MoneyFormatter::rupiah($filteredTransfer) }}</div>
            </div>
        </div>
    @endif
</div>

{{-- Search & Filter Panel --}}
<div class="ff-card p-3 mb-4">
    <form method="GET" action="{{ $listRoute }}" class="row g-2 align-items-end" data-no-loading>
        <div class="col-md-4 col-lg-3">
            <label class="form-label small fw-semibold mb-1">Pencarian</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text"><i data-lucide="search" style="width:14px;height:14px;"></i></span>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Nama, catatan, rekening...">
            </div>
        </div>

        @if (!$forcedType)
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Jenis</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="">Semua Jenis</option>
                    <option value="income" {{ ($filters['type'] ?? '') === 'income' ? 'selected' : '' }}>Pemasukan</option>
                    <option value="expense" {{ ($filters['type'] ?? '') === 'expense' ? 'selected' : '' }}>Pengeluaran</option>
                    <option value="transfer" {{ ($filters['type'] ?? '') === 'transfer' ? 'selected' : '' }}>Transfer</option>
                </select>
            </div>
        @endif

        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold mb-1">Kategori</label>
            <select name="category_id" class="form-select form-select-sm">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    @if (!$forcedType || $cat->type === $forcedType)
                        <option value="{{ $cat->id }}" {{ (string)($filters['category_id'] ?? '') === (string)$cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endif
                @endforeach
            </select>
        </div>

        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold mb-1">Rekening</label>
            <select name="account_id" class="form-select form-select-sm">
                <option value="">Semua Rekening</option>
                @foreach ($accounts as $acc)
                    <option value="{{ $acc->id }}" {{ (string)($filters['account_id'] ?? '') === (string)$acc->id ? 'selected' : '' }}>
                        {{ $acc->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control form-control-sm">
        </div>

        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
            <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control form-control-sm">
        </div>

        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold mb-1">Urutkan</label>
            <select name="sort_by" class="form-select form-select-sm">
                <option value="transaction_date" {{ ($filters['sort_by'] ?? 'transaction_date') === 'transaction_date' ? 'selected' : '' }}>Tanggal</option>
                <option value="amount" {{ ($filters['sort_by'] ?? '') === 'amount' ? 'selected' : '' }}>Nominal</option>
            </select>
        </div>

        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold mb-1">Arah</label>
            <select name="sort_dir" class="form-select form-select-sm">
                <option value="desc" {{ ($filters['sort_dir'] ?? 'desc') === 'desc' ? 'selected' : '' }}>Terbesar / Terbaru</option>
                <option value="asc" {{ ($filters['sort_dir'] ?? '') === 'asc' ? 'selected' : '' }}>Terkecil / Terlama</option>
            </select>
        </div>

        <div class="col-md-auto ms-auto d-flex gap-2">
            <button type="submit" class="btn btn-navy btn-sm px-3">Filter</button>
            <a href="{{ $listRoute }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

{{-- Transactions Table --}}
<div class="ff-card overflow-hidden">
    @if ($transactions->isEmpty())
        <div class="ff-empty-state">
            <span class="ff-empty-icon"><i data-lucide="receipt"></i></span>
            <h2 class="h6 fw-bold">Tidak Ada Transaksi Ditemukan</h2>
            <p class="small text-secondary mb-3">Belum ada transaksi yang sesuai filter atau Anda belum mencatat transaksi.</p>
            <button type="button"
                    class="btn btn-navy btn-sm px-3"
                    data-bs-toggle="modal"
                    data-bs-target="#transactionFormModal"
                    data-tx-modal="create"
                    data-default-type="{{ $defaultCreateType }}"
                    data-store-url="{{ route('transactions.store') }}">
                Tambah Transaksi Pertama
            </button>
        </div>
    @else
        <div class="table-responsive">
            <table class="table ff-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Transaksi</th>
                        <th>Jenis</th>
                        <th>Rekening</th>
                        <th>Metode</th>
                        <th class="text-end">Nominal</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transactions as $tx)
                        <tr>
                            <td class="small text-secondary text-nowrap">
                                {{ $tx->transaction_date->format('d M Y') }}
                            </td>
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
                                        <div class="small text-secondary d-flex align-items-center gap-2">
                                            <span>{{ $tx->type === 'transfer' ? 'Transfer Saldo' : ($tx->category?->name ?? '-') }}</span>
                                            @if ($tx->attachment_path)
                                                <i data-lucide="paperclip" style="width:12px;height:12px;" title="Ada lampiran"></i>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if ($tx->type === 'income')
                                    <span class="ff-badge ff-badge-income">Pemasukan</span>
                                @elseif ($tx->type === 'expense')
                                    <span class="ff-badge ff-badge-expense">Pengeluaran</span>
                                @else
                                    <span class="ff-badge ff-badge-transfer">Transfer</span>
                                @endif
                            </td>
                            <td class="small">
                                <span class="fw-medium">{{ $tx->account?->name }}</span>
                                @if ($tx->type === 'transfer' && $tx->destinationAccount)
                                    <span class="text-secondary mx-1">&rarr;</span>
                                    <span class="fw-medium">{{ $tx->destinationAccount->name }}</span>
                                @endif
                            </td>
                            <td class="small text-secondary">{{ $tx->payment_method ?: '-' }}</td>
                            <td class="text-end fw-bold tabular-nums text-nowrap {{ $tx->type === 'income' ? 'text-success' : ($tx->type === 'expense' ? 'text-danger' : 'text-primary') }}">
                                {{ $tx->type === 'income' ? '+' : ($tx->type === 'expense' ? '-' : '') }}{{ \App\Support\MoneyFormatter::rupiah($tx->amount) }}
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('transactions.show', $tx) }}" class="btn btn-sm btn-outline-secondary" title="Detail">
                                    <i data-lucide="eye" style="width:14px;height:14px;"></i>
                                </a>
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary"
                                        title="Edit"
                                        data-bs-toggle="modal"
                                        data-bs-target="#transactionFormModal"
                                        data-tx-modal="edit"
                                        data-update-url="{{ route('transactions.update', $tx) }}"
                                        data-type="{{ $tx->type }}"
                                        data-title="{{ $tx->title }}"
                                        data-amount="{{ (float) $tx->amount }}"
                                        data-account-id="{{ $tx->account_id }}"
                                        data-destination-account-id="{{ $tx->destination_account_id }}"
                                        data-category-id="{{ $tx->category_id }}"
                                        data-date="{{ $tx->transaction_date->format('Y-m-d') }}"
                                        data-payment-method="{{ $tx->payment_method }}"
                                        data-notes="{{ $tx->notes }}"
                                        data-attachment-url="{{ $tx->attachment_url }}">
                                    <i data-lucide="pencil" style="width:14px;height:14px;"></i>
                                </button>
                                <button type="button"
                                        class="btn btn-sm btn-outline-danger"
                                        title="Hapus"
                                        data-confirm-delete
                                        data-action="{{ route('transactions.destroy', $tx) }}"
                                        data-message="Hapus transaksi '{{ $tx->title }}' senilai {{ \App\Support\MoneyFormatter::rupiah($tx->amount) }}? Saldo rekening terkait akan disesuaikan otomatis.">
                                    <i data-lucide="trash-2" style="width:14px;height:14px;"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($transactions->hasPages())
            <div class="p-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-secondary">
                    Menampilkan {{ $transactions->firstItem() }}–{{ $transactions->lastItem() }} dari {{ $transactions->total() }} transaksi
                </div>
                {{ $transactions->links() }}
            </div>
        @endif
    @endif
</div>
@endsection

@push('modals')
    @include('partials.transaction-modal')
@endpush
