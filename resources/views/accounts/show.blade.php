@extends('layouts.app')

@section('title', 'Detail Rekening — ' . $account->name)
@section('page_title', $account->name)
@section('page_subtitle', $account->type_label . ' • Status: ' . $account->status_label)

@section('topbar_actions')
    <a href="{{ route('accounts.index') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
        <i data-lucide="arrow-left" style="width:15px;height:15px;"></i>
        Semua Rekening
    </a>
@endsection

@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="ff-card p-3">
            <div class="small text-secondary">Saldo Saat Ini</div>
            <div class="fs-5 fw-bold tabular-nums text-primary mt-1">{{ \App\Support\MoneyFormatter::rupiah($ledger['current_balance']) }}</div>
            <div class="small text-secondary">Saldo Awal: {{ \App\Support\MoneyFormatter::rupiah($ledger['initial_balance']) }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="ff-card p-3">
            <div class="small text-secondary">Total Pemasukan</div>
            <div class="fs-5 fw-bold tabular-nums text-success mt-1">{{ \App\Support\MoneyFormatter::rupiah($ledger['total_income']) }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="ff-card p-3">
            <div class="small text-secondary">Total Pengeluaran</div>
            <div class="fs-5 fw-bold tabular-nums text-danger mt-1">{{ \App\Support\MoneyFormatter::rupiah($ledger['total_expense']) }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="ff-card p-3">
            <div class="small text-secondary">Arus Transfer</div>
            <div class="small mt-1 tabular-nums">
                <span class="text-success fw-semibold">+{{ \App\Support\MoneyFormatter::rupiah($ledger['transfer_in']) }}</span>
                <span class="text-secondary">masuk</span>
            </div>
            <div class="small tabular-nums">
                <span class="text-danger fw-semibold">-{{ \App\Support\MoneyFormatter::rupiah($ledger['transfer_out']) }}</span>
                <span class="text-secondary">keluar</span>
            </div>
        </div>
    </div>
</div>

<div class="ff-card overflow-hidden">
    <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
        <div>
            <h2 class="h6 fw-bold mb-0">Riwayat Transaksi Rekening</h2>
            <div class="small text-secondary">{{ $account->description ?: 'Seluruh aktivitas keluar-masuk rekening ini' }}</div>
        </div>
    </div>

    @if ($transactions->isEmpty())
        <div class="ff-empty-state">
            <span class="ff-empty-icon"><i data-lucide="history"></i></span>
            <div class="fw-semibold">Belum Ada Transaksi di Rekening Ini</div>
            <p class="small text-secondary mb-0">Transaksi yang menggunakan rekening ini akan muncul di sini.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table ff-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Transaksi</th>
                        <th>Jenis</th>
                        <th>Keterangan Alur</th>
                        <th class="text-end">Dampak Saldo</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transactions as $tx)
                        @php
                            $isTransferIn = $tx->type === 'transfer' && (int) $tx->destination_account_id === (int) $account->id;
                            $isPositive = $tx->type === 'income' || $isTransferIn;
                        @endphp
                        <tr>
                            <td class="small text-secondary">{{ $tx->transaction_date->format('d M Y') }}</td>
                            <td>
                                <a href="{{ route('transactions.show', $tx) }}" class="fw-semibold text-decoration-none text-body">
                                    {{ $tx->title }}
                                </a>
                                <div class="small text-secondary">{{ $tx->category?->name ?? ($tx->type === 'transfer' ? 'Transfer Antar Rekening' : '-') }}</div>
                            </td>
                            <td>
                                @if ($tx->type === 'income')
                                    <span class="ff-badge ff-badge-income">Pemasukan</span>
                                @elseif ($tx->type === 'expense')
                                    <span class="ff-badge ff-badge-expense">Pengeluaran</span>
                                @else
                                    <span class="ff-badge ff-badge-transfer">{{ $isTransferIn ? 'Transfer Masuk' : 'Transfer Keluar' }}</span>
                                @endif
                            </td>
                            <td class="small text-secondary">
                                @if ($tx->type === 'transfer')
                                    {{ $tx->account?->name }} &rarr; {{ $tx->destinationAccount?->name }}
                                @else
                                    {{ $tx->payment_method ?: '-' }}
                                @endif
                            </td>
                            <td class="text-end fw-bold tabular-nums {{ $isPositive ? 'text-success' : 'text-danger' }}">
                                {{ $isPositive ? '+' : '-' }}{{ \App\Support\MoneyFormatter::rupiah($tx->amount) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($transactions->hasPages())
            <div class="p-3 border-top">{{ $transactions->links() }}</div>
        @endif
    @endif
</div>
@endsection
