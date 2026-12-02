<div class="modal fade" id="transactionFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <form id="txModalForm" method="POST" action="{{ route('transactions.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" id="txModalMethod" value="POST">

                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
                        <span class="ff-stat-icon is-navy" style="width:34px;height:34px;border-radius:9px;">
                            <i data-lucide="arrow-left-right" style="width:17px;height:17px;"></i>
                        </span>
                        <span id="txModalTitle">Tambah Transaksi Baru</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="txType" class="form-label fw-semibold small">Jenis Transaksi</label>
                            <select name="type" id="txType" class="form-select" required>
                                <option value="expense">Pengeluaran</option>
                                <option value="income">Pemasukan</option>
                                <option value="transfer">Transfer Antar Rekening</option>
                            </select>
                        </div>

                        <div class="col-md-8">
                            <label for="txTitle" class="form-label fw-semibold small">Nama Transaksi</label>
                            <input type="text" name="title" id="txTitle" class="form-control" placeholder="Contoh: Makan Siang / Gaji Bulanan" required maxlength="150">
                        </div>

                        <div class="col-md-6">
                            <label for="txAmount" class="form-label fw-semibold small">Nominal (Rp)</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" step="0.01" min="0.01" name="amount" id="txAmount" class="form-control tabular-nums" placeholder="0" required>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="txDate" class="form-label fw-semibold small">Tanggal Transaksi</label>
                            <input type="date" name="transaction_date" id="txDate" class="form-control" value="{{ now()->toDateString() }}" required>
                        </div>

                        <div class="col-md-6">
                            <label for="txAccount" id="txAccountLabel" class="form-label fw-semibold small">Rekening Sumber</label>
                            <select name="account_id" id="txAccount" class="form-select" required>
                                <option value="">-- Pilih Rekening --</option>
                                @foreach ($activeAccounts ?? $accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }} ({{ \App\Support\MoneyFormatter::rupiah($acc->current_balance) }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6" id="txCategoryGroup">
                            <label for="txCategory" class="form-label fw-semibold small">Kategori</label>
                            <select name="category_id" id="txCategory" class="form-select">
                                <option value="">-- Pilih Kategori --</option>
                                @foreach ($incomeCategories as $cat)
                                    <option value="{{ $cat->id }}" data-type="income">{{ $cat->name }} (Pemasukan)</option>
                                @endforeach
                                @foreach ($expenseCategories as $cat)
                                    <option value="{{ $cat->id }}" data-type="expense">{{ $cat->name }} (Pengeluaran)</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 d-none" id="txDestinationGroup">
                            <label for="txDestinationAccount" class="form-label fw-semibold small">Rekening Tujuan</label>
                            <select name="destination_account_id" id="txDestinationAccount" class="form-select">
                                <option value="">-- Pilih Rekening Tujuan --</option>
                                @foreach ($activeAccounts ?? $accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }} ({{ \App\Support\MoneyFormatter::rupiah($acc->current_balance) }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="txPaymentMethod" class="form-label fw-semibold small">Metode Pembayaran</label>
                            <select name="payment_method" id="txPaymentMethod" class="form-select">
                                <option value="">-- Pilih Metode --</option>
                                @foreach ($paymentMethods as $pm)
                                    <option value="{{ $pm }}">{{ $pm }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="txAttachment" class="form-label fw-semibold small">Lampiran Bukti (Opsional)</label>
                            <input type="file" name="attachment" id="txAttachment" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf">
                            <div class="form-text">JPG, PNG, WEBP, atau PDF (Maks 4 MB).</div>
                            <div id="txExistingAttachment" class="d-none mt-2 small">
                                <a id="txExistingAttachmentLink" href="#" target="_blank" class="text-decoration-none me-3">
                                    Lihat lampiran saat ini
                                </a>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="remove_attachment" value="1" id="txRemoveAttachment">
                                    <label class="form-check-label text-danger" for="txRemoveAttachment">Hapus lampiran</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label for="txNotes" class="form-label fw-semibold small">Catatan</label>
                            <textarea name="notes" id="txNotes" rows="2" class="form-control" placeholder="Tambahkan detail atau keterangan tambahan..."></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-navy px-4">Simpan Transaksi</button>
                </div>
            </form>
        </div>
    </div>
</div>
