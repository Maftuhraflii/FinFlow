@extends('layouts.app')

@section('title', 'Manajemen Rekening')
@section('page_title', 'Manajemen Rekening')
@section('page_subtitle', 'Kelola rekening bank, dompet tunai, dan e-wallet dengan saldo otomatis')

@section('topbar_actions')
    <button type="button"
            class="btn btn-navy btn-sm d-inline-flex align-items-center gap-1 px-3"
            data-bs-toggle="modal"
            data-bs-target="#accountFormModal"
            data-acc-modal="create"
            data-store-url="{{ route('accounts.store') }}">
        <i data-lucide="plus" style="width:16px;height:16px;"></i>
        <span>Tambah Rekening</span>
    </button>
@endsection

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="ff-card p-3">
            <div class="small text-secondary">Total Saldo Seluruh Rekening</div>
            <div class="fs-4 fw-bold tabular-nums text-primary mt-1">{{ \App\Support\MoneyFormatter::rupiah($totalBalance) }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="ff-card p-3">
            <div class="small text-secondary">Total Saldo Awal</div>
            <div class="fs-4 fw-bold tabular-nums mt-1">{{ \App\Support\MoneyFormatter::rupiah($totalInitial) }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="ff-card p-3">
            <div class="small text-secondary">Jumlah Rekening Aktif</div>
            <div class="fs-4 fw-bold tabular-nums mt-1">{{ $accounts->where('status', 'active')->count() }} / {{ $accounts->count() }}</div>
        </div>
    </div>
</div>

@if ($accounts->isEmpty())
    <div class="ff-card ff-empty-state">
        <span class="ff-empty-icon"><i data-lucide="landmark"></i></span>
        <h2 class="h6 fw-bold">Belum Ada Rekening</h2>
        <p class="small text-secondary mb-3">Tambahkan rekening bank, dompet tunai, atau e-wallet Anda.</p>
        <button type="button" class="btn btn-navy btn-sm px-3" data-bs-toggle="modal" data-bs-target="#accountFormModal" data-acc-modal="create" data-store-url="{{ route('accounts.store') }}">
            Tambah Rekening Pertama
        </button>
    </div>
@else
    <div class="row g-4">
        @foreach ($accounts as $acc)
            <div class="col-md-6 col-xl-4">
                <div class="ff-card ff-card-hover p-4 h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="ff-icon-chip" style="background:{{ $acc->color }};width:44px;height:44px;">
                                <i data-lucide="{{ $acc->icon ?: 'wallet' }}" style="width:20px;height:20px;"></i>
                            </span>
                            <div>
                                <h2 class="h6 fw-bold mb-0">{{ $acc->name }}</h2>
                                <div class="small text-secondary">{{ $acc->type_label }}</div>
                            </div>
                        </div>
                        <span class="badge {{ $acc->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">
                            {{ $acc->status_label }}
                        </span>
                    </div>

                    <div class="mb-3">
                        <div class="small text-secondary">Saldo Saat Ini</div>
                        <div class="fs-4 fw-bold tabular-nums {{ (float) $acc->current_balance < 0 ? 'text-danger' : 'text-primary' }}">
                            {{ \App\Support\MoneyFormatter::rupiah($acc->current_balance) }}
                        </div>
                        <div class="small text-secondary tabular-nums">
                            Saldo Awal: {{ \App\Support\MoneyFormatter::rupiah($acc->initial_balance) }}
                        </div>
                    </div>

                    <p class="small text-secondary flex-grow-1 mb-3">
                        {{ $acc->description ?: 'Tidak ada deskripsi tambahan.' }}
                    </p>

                    <div class="pt-3 border-top d-flex justify-content-between align-items-center gap-2">
                        <a href="{{ route('accounts.show', $acc) }}" class="btn btn-outline-primary btn-sm flex-grow-1">
                            <i data-lucide="history" class="me-1" style="width:14px;height:14px;"></i>
                            Detail & Riwayat
                        </a>
                        <button type="button"
                                class="btn btn-outline-secondary btn-sm"
                                title="Edit"
                                data-bs-toggle="modal"
                                data-bs-target="#accountFormModal"
                                data-acc-modal="edit"
                                data-update-url="{{ route('accounts.update', $acc) }}"
                                data-name="{{ $acc->name }}"
                                data-type="{{ $acc->type }}"
                                data-initial-balance="{{ (float) $acc->initial_balance }}"
                                data-status="{{ $acc->status }}"
                                data-color="{{ $acc->color }}"
                                data-icon="{{ $acc->icon }}"
                                data-description="{{ $acc->description }}">
                            <i data-lucide="pencil" style="width:14px;height:14px;"></i>
                        </button>
                        <button type="button"
                                class="btn btn-outline-danger btn-sm"
                                title="Hapus"
                                data-confirm-delete
                                data-action="{{ route('accounts.destroy', $acc) }}"
                                data-message="Hapus rekening '{{ $acc->name }}'? Rekening yang memiliki transaksi tidak dapat dihapus.">
                            <i data-lucide="trash-2" style="width:14px;height:14px;"></i>
                        </button>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection

@push('modals')
<div class="modal fade" id="accountFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form id="accModalForm" method="POST" action="{{ route('accounts.store') }}">
                @csrf
                <input type="hidden" name="_method" id="accModalMethod" value="POST">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="accModalTitle">Tambah Rekening</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="accName" class="form-label fw-semibold small">Nama Rekening</label>
                            <input type="text" name="name" id="accName" class="form-control" placeholder="Contoh: Bank BCA, Cash, GoPay" required maxlength="100">
                        </div>
                        <div class="col-md-6">
                            <label for="accType" class="form-label fw-semibold small">Jenis Rekening</label>
                            <select name="type" id="accType" class="form-select" required>
                                @foreach ($accountTypes as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="accStatus" class="form-label fw-semibold small">Status</label>
                            <select name="status" id="accStatus" class="form-select" required>
                                <option value="active">Aktif</option>
                                <option value="inactive">Nonaktif</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="accInitialBalance" class="form-label fw-semibold small">Saldo Awal (Rp)</label>
                            <input type="number" step="0.01" name="initial_balance" id="accInitialBalance" class="form-control tabular-nums" value="0" required>
                        </div>
                        <div class="col-md-3">
                            <label for="accColor" class="form-label fw-semibold small">Warna</label>
                            <input type="color" name="color" id="accColor" class="form-control form-control-color w-100" value="#1e3a8a">
                        </div>
                        <div class="col-md-3">
                            <label for="accIcon" class="form-label fw-semibold small">Ikon</label>
                            <select name="icon" id="accIcon" class="form-select">
                                <option value="wallet">Wallet</option>
                                <option value="landmark">Bank</option>
                                <option value="banknote">Tunai</option>
                                <option value="smartphone">HP / E-Wallet</option>
                                <option value="credit-card">Kartu</option>
                                <option value="trending-up">Investasi</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="accDescription" class="form-label fw-semibold small">Deskripsi</label>
                            <textarea name="description" id="accDescription" rows="2" class="form-control" placeholder="Keterangan kegunaan rekening..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-navy px-4">Simpan Rekening</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endpush

@push('scripts')
<script>
document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-acc-modal]');
    if (!btn) return;
    const form = document.getElementById('accModalForm');
    const method = document.getElementById('accModalMethod');
    const title = document.getElementById('accModalTitle');
    if (btn.getAttribute('data-acc-modal') === 'create') {
        title.textContent = 'Tambah Rekening Baru';
        form.action = btn.getAttribute('data-store-url');
        method.value = 'POST';
        form.reset();
        document.getElementById('accColor').value = '#1e3a8a';
        document.getElementById('accInitialBalance').value = '0';
    } else {
        title.textContent = 'Edit Rekening';
        form.action = btn.getAttribute('data-update-url');
        method.value = 'PUT';
        document.getElementById('accName').value = btn.getAttribute('data-name') || '';
        document.getElementById('accType').value = btn.getAttribute('data-type') || 'bank';
        document.getElementById('accInitialBalance').value = btn.getAttribute('data-initial-balance') || '0';
        document.getElementById('accStatus').value = btn.getAttribute('data-status') || 'active';
        document.getElementById('accColor').value = btn.getAttribute('data-color') || '#1e3a8a';
        document.getElementById('accIcon').value = btn.getAttribute('data-icon') || 'wallet';
        document.getElementById('accDescription').value = btn.getAttribute('data-description') || '';
    }
});
</script>
@endpush
