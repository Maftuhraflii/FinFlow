@extends('layouts.app')

@section('title', 'Manajemen Kategori')
@section('page_title', 'Manajemen Kategori')
@section('page_subtitle', 'Atur kategori pemasukan dan pengeluaran dengan warna serta ikon khusus')

@section('topbar_actions')
    <button type="button"
            class="btn btn-navy btn-sm d-inline-flex align-items-center gap-1 px-3"
            data-bs-toggle="modal"
            data-bs-target="#categoryFormModal"
            data-cat-modal="create"
            data-store-url="{{ route('categories.store') }}">
        <i data-lucide="plus" style="width:16px;height:16px;"></i>
        <span>Tambah Kategori</span>
    </button>
@endsection

@section('content')
<div class="row g-4">
    {{-- Income Categories --}}
    <div class="col-lg-6">
        <div class="ff-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <span class="ff-stat-icon is-income" style="width:36px;height:36px;">
                        <i data-lucide="arrow-down-left" style="width:18px;height:18px;"></i>
                    </span>
                    <div>
                        <h2 class="h6 fw-bold mb-0">Kategori Pemasukan</h2>
                        <div class="small text-secondary">{{ $incomeCategories->count() }} kategori tersedia</div>
                    </div>
                </div>
                <button type="button"
                        class="btn btn-outline-success btn-sm"
                        data-bs-toggle="modal"
                        data-bs-target="#categoryFormModal"
                        data-cat-modal="create"
                        data-default-type="income"
                        data-store-url="{{ route('categories.store') }}">
                    + Pemasukan
                </button>
            </div>

            <div class="d-flex flex-column gap-2">
                @foreach ($incomeCategories as $cat)
                    @php $inUse = ($cat->transactions_count + $cat->budgets_count) > 0; @endphp
                    <div class="d-flex align-items-center justify-content-between p-2 rounded-3 border">
                        <div class="d-flex align-items-center gap-3">
                            <span class="ff-icon-chip" style="background:{{ $cat->color }};">
                                <i data-lucide="{{ $cat->icon }}" style="width:17px;height:17px;"></i>
                            </span>
                            <div>
                                <div class="fw-semibold small">{{ $cat->name }}</div>
                                <div class="text-secondary" style="font-size:0.75rem;">
                                    {{ $cat->transactions_count }} transaksi
                                    @if ($cat->is_default)
                                        &middot; <span class="text-primary">Default</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="d-flex gap-1">
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#categoryFormModal"
                                    data-cat-modal="edit"
                                    data-update-url="{{ route('categories.update', $cat) }}"
                                    data-name="{{ $cat->name }}"
                                    data-type="{{ $cat->type }}"
                                    data-color="{{ $cat->color }}"
                                    data-icon="{{ $cat->icon }}">
                                <i data-lucide="pencil" style="width:14px;height:14px;"></i>
                            </button>
                            <button type="button"
                                    class="btn btn-sm {{ $inUse ? 'btn-outline-secondary' : 'btn-outline-danger' }}"
                                    title="{{ $inUse ? 'Kategori sudah digunakan transaksi' : 'Hapus' }}"
                                    data-confirm-delete
                                    data-action="{{ route('categories.destroy', $cat) }}"
                                    data-message="Hapus kategori '{{ $cat->name }}'?"
                                    {{ $inUse ? 'disabled' : '' }}>
                                <i data-lucide="trash-2" style="width:14px;height:14px;"></i>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Expense Categories --}}
    <div class="col-lg-6">
        <div class="ff-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <span class="ff-stat-icon is-expense" style="width:36px;height:36px;">
                        <i data-lucide="arrow-up-right" style="width:18px;height:18px;"></i>
                    </span>
                    <div>
                        <h2 class="h6 fw-bold mb-0">Kategori Pengeluaran</h2>
                        <div class="small text-secondary">{{ $expenseCategories->count() }} kategori tersedia</div>
                    </div>
                </div>
                <button type="button"
                        class="btn btn-outline-danger btn-sm"
                        data-bs-toggle="modal"
                        data-bs-target="#categoryFormModal"
                        data-cat-modal="create"
                        data-default-type="expense"
                        data-store-url="{{ route('categories.store') }}">
                    + Pengeluaran
                </button>
            </div>

            <div class="d-flex flex-column gap-2">
                @foreach ($expenseCategories as $cat)
                    @php $inUse = ($cat->transactions_count + $cat->budgets_count) > 0; @endphp
                    <div class="d-flex align-items-center justify-content-between p-2 rounded-3 border">
                        <div class="d-flex align-items-center gap-3">
                            <span class="ff-icon-chip" style="background:{{ $cat->color }};">
                                <i data-lucide="{{ $cat->icon }}" style="width:17px;height:17px;"></i>
                            </span>
                            <div>
                                <div class="fw-semibold small">{{ $cat->name }}</div>
                                <div class="text-secondary" style="font-size:0.75rem;">
                                    {{ $cat->transactions_count }} transaksi &middot; {{ $cat->budgets_count }} anggaran
                                    @if ($cat->is_default)
                                        &middot; <span class="text-primary">Default</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="d-flex gap-1">
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#categoryFormModal"
                                    data-cat-modal="edit"
                                    data-update-url="{{ route('categories.update', $cat) }}"
                                    data-name="{{ $cat->name }}"
                                    data-type="{{ $cat->type }}"
                                    data-color="{{ $cat->color }}"
                                    data-icon="{{ $cat->icon }}">
                                <i data-lucide="pencil" style="width:14px;height:14px;"></i>
                            </button>
                            <button type="button"
                                    class="btn btn-sm {{ $inUse ? 'btn-outline-secondary' : 'btn-outline-danger' }}"
                                    title="{{ $inUse ? 'Kategori sudah digunakan transaksi atau anggaran' : 'Hapus' }}"
                                    data-confirm-delete
                                    data-action="{{ route('categories.destroy', $cat) }}"
                                    data-message="Hapus kategori '{{ $cat->name }}'?"
                                    {{ $inUse ? 'disabled' : '' }}>
                                <i data-lucide="trash-2" style="width:14px;height:14px;"></i>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

@push('modals')
<div class="modal fade" id="categoryFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form id="catModalForm" method="POST" action="{{ route('categories.store') }}">
                @csrf
                <input type="hidden" name="_method" id="catModalMethod" value="POST">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="catModalTitle">Tambah Kategori</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="catName" class="form-label fw-semibold small">Nama Kategori</label>
                            <input type="text" name="name" id="catName" class="form-control" placeholder="Contoh: Olahraga, Sedekah, Dividen" required maxlength="100">
                        </div>
                        <div class="col-md-6">
                            <label for="catType" class="form-label fw-semibold small">Jenis Transaksi</label>
                            <select name="type" id="catType" class="form-select" required>
                                <option value="expense">Pengeluaran</option>
                                <option value="income">Pemasukan</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="catColor" class="form-label fw-semibold small">Warna Kategori</label>
                            <input type="color" name="color" id="catColor" class="form-control form-control-color w-100" value="#1e3a8a" required>
                        </div>
                        <div class="col-12">
                            <label for="catIcon" class="form-label fw-semibold small">Ikon Kategori (Lucide)</label>
                            <select name="icon" id="catIcon" class="form-select" required>
                                @foreach ($availableIcons as $ic)
                                    <option value="{{ $ic }}">{{ ucfirst(str_replace('-', ' ', $ic)) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-navy px-4">Simpan Kategori</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endpush

@push('scripts')
<script>
document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-cat-modal]');
    if (!btn) return;
    const form = document.getElementById('catModalForm');
    const method = document.getElementById('catModalMethod');
    const title = document.getElementById('catModalTitle');
    if (btn.getAttribute('data-cat-modal') === 'create') {
        title.textContent = 'Tambah Kategori Baru';
        form.action = btn.getAttribute('data-store-url');
        method.value = 'POST';
        form.reset();
        document.getElementById('catType').value = btn.getAttribute('data-default-type') || 'expense';
        document.getElementById('catColor').value = '#1e3a8a';
        document.getElementById('catIcon').value = 'tag';
    } else {
        title.textContent = 'Edit Kategori';
        form.action = btn.getAttribute('data-update-url');
        method.value = 'PUT';
        document.getElementById('catName').value = btn.getAttribute('data-name') || '';
        document.getElementById('catType').value = btn.getAttribute('data-type') || 'expense';
        document.getElementById('catColor').value = btn.getAttribute('data-color') || '#1e3a8a';
        document.getElementById('catIcon').value = btn.getAttribute('data-icon') || 'tag';
    }
});
</script>
@endpush
