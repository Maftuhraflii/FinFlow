@extends('layouts.app')

@section('title', 'Detail Transaksi')
@section('page_title', 'Detail Transaksi')
@section('page_subtitle', $transaction->title)

@section('topbar_actions')
    <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
        <i data-lucide="arrow-left" style="width:15px;height:15px;"></i>
        Kembali
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="ff-card p-4">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 pb-4 border-bottom">
                <div class="d-flex align-items-center gap-3">
                    @if ($transaction->type === 'transfer')
                        <span class="ff-icon-chip" style="background:#2563eb;width:48px;height:48px;">
                            <i data-lucide="arrow-left-right" style="width:22px;height:22px;"></i>
                        </span>
                    @else
                        <span class="ff-icon-chip" style="background:{{ $transaction->category?->color ?? '#1e3a8a' }};width:48px;height:48px;">
                            <i data-lucide="{{ $transaction->category?->icon ?? 'tag' }}" style="width:22px;height:22px;"></i>
                        </span>
                    @endif
                    <div>
                        <h2 class="h5 fw-bold mb-1">{{ $transaction->title }}</h2>
                        <span class="ff-badge {{ $transaction->type === 'income' ? 'ff-badge-income' : ($transaction->type === 'expense' ? 'ff-badge-expense' : 'ff-badge-transfer') }}">
                            {{ $transaction->type_label }}
                        </span>
                    </div>
                </div>
                <div class="text-md-end">
                    <div class="small text-secondary">Nominal</div>
                    <div class="fs-3 fw-bold tabular-nums {{ $transaction->type === 'income' ? 'text-success' : ($transaction->type === 'expense' ? 'text-danger' : 'text-primary') }}">
                        {{ \App\Support\MoneyFormatter::rupiah($transaction->amount) }}
                    </div>
                </div>
            </div>

            <div class="row g-3 py-4">
                <div class="col-sm-6">
                    <div class="small text-secondary">Tanggal Transaksi</div>
                    <div class="fw-semibold">{{ $transaction->transaction_date->translatedFormat('l, d F Y') }}</div>
                </div>
                <div class="col-sm-6">
                    <div class="small text-secondary">Kategori</div>
                    <div class="fw-semibold">
                        {{ $transaction->type === 'transfer' ? 'Transfer Antar Rekening' : ($transaction->category?->name ?? '-') }}
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="small text-secondary">{{ $transaction->type === 'income' ? 'Rekening Penerima' : 'Rekening Sumber' }}</div>
                    <div class="fw-semibold">
                        @if ($transaction->account)
                            <a href="{{ route('accounts.show', $transaction->account) }}" class="text-decoration-none">
                                {{ $transaction->account->name }}
                            </a>
                        @else
                            -
                        @endif
                    </div>
                </div>
                @if ($transaction->type === 'transfer')
                    <div class="col-sm-6">
                        <div class="small text-secondary">Rekening Tujuan</div>
                        <div class="fw-semibold">
                            @if ($transaction->destinationAccount)
                                <a href="{{ route('accounts.show', $transaction->destinationAccount) }}" class="text-decoration-none">
                                    {{ $transaction->destinationAccount->name }}
                                </a>
                            @else
                                -
                            @endif
                        </div>
                    </div>
                @endif
                <div class="col-sm-6">
                    <div class="small text-secondary">Metode Pembayaran</div>
                    <div class="fw-semibold">{{ $transaction->payment_method ?: '-' }}</div>
                </div>
                <div class="col-12">
                    <div class="small text-secondary">Catatan</div>
                    <div class="p-3 rounded-3 bg-body-tertiary mt-1 small">
                        {{ $transaction->notes ?: 'Tidak ada catatan tambahan.' }}
                    </div>
                </div>
                @if ($transaction->attachment_url)
                    <div class="col-12">
                        <div class="small text-secondary mb-2">Lampiran Bukti Transaksi</div>
                        @if (str_ends_with(strtolower($transaction->attachment_path), '.pdf'))
                            <a href="{{ $transaction->attachment_url }}" target="_blank" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-2">
                                <i data-lucide="file-text" style="width:16px;height:16px;"></i>
                                Buka Dokumen PDF
                            </a>
                        @else
                            <a href="{{ $transaction->attachment_url }}" target="_blank">
                                <img src="{{ $transaction->attachment_url }}" alt="Bukti Transaksi" class="img-fluid rounded-3 border" style="max-height: 320px;">
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            <div class="pt-3 border-top d-flex justify-content-between align-items-center">
                <div class="small text-secondary">
                    Dicatat {{ $transaction->created_at->diffForHumans() }}
                </div>
                <button type="button"
                        class="btn btn-outline-danger btn-sm"
                        data-confirm-delete
                        data-action="{{ route('transactions.destroy', $transaction) }}"
                        data-message="Hapus transaksi '{{ $transaction->title }}'?">
                    <i data-lucide="trash-2" class="me-1" style="width:14px;height:14px;"></i>
                    Hapus Transaksi
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
