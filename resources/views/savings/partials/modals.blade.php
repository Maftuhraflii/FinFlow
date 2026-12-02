<div class="modal fade" id="savingsGoalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form id="goalModalForm" method="POST" action="{{ route('savings.store') }}">
                @csrf
                <input type="hidden" name="_method" id="goalModalMethod" value="POST">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="goalModalTitle">Tambah Target Tabungan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="goalName" class="form-label fw-semibold small">Nama Target</label>
                            <input type="text" name="name" id="goalName" class="form-control" placeholder="Contoh: Dana Darurat, Membeli Laptop" required maxlength="150">
                        </div>
                        <div class="col-md-6">
                            <label for="goalTargetAmount" class="form-label fw-semibold small">Target Nominal (Rp)</label>
                            <input type="number" step="0.01" min="1" name="target_amount" id="goalTargetAmount" class="form-control tabular-nums" required>
                        </div>
                        <div class="col-md-6" id="goalInitialGroup">
                            <label for="goalInitialAmount" class="form-label fw-semibold small">Setoran Awal (Opsional)</label>
                            <input type="number" step="0.01" min="0" name="initial_amount" id="goalInitialAmount" class="form-control tabular-nums" value="0">
                        </div>
                        <div class="col-md-6">
                            <label for="goalStartDate" class="form-label fw-semibold small">Tanggal Mulai</label>
                            <input type="date" name="start_date" id="goalStartDate" class="form-control" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-md-6">
                            <label for="goalTargetDate" class="form-label fw-semibold small">Tanggal Target</label>
                            <input type="date" name="target_date" id="goalTargetDate" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label for="goalAccount" class="form-label fw-semibold small">Rekening Penyimpanan</label>
                            <select name="account_id" id="goalAccount" class="form-select">
                                <option value="">-- Tidak Ditautkan --</option>
                                @foreach ($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 d-none" id="goalStatusGroup">
                            <label for="goalStatus" class="form-label fw-semibold small">Status</label>
                            <select name="status" id="goalStatus" class="form-select">
                                <option value="active">Aktif</option>
                                <option value="completed">Tercapai</option>
                                <option value="paused">Ditunda</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="goalColor" class="form-label fw-semibold small">Warna</label>
                            <input type="color" name="color" id="goalColor" class="form-control form-control-color w-100" value="#1e3a8a">
                        </div>
                        <div class="col-md-6">
                            <label for="goalIcon" class="form-label fw-semibold small">Ikon</label>
                            <select name="icon" id="goalIcon" class="form-select">
                                <option value="target">Target</option>
                                <option value="shield">Dana Darurat</option>
                                <option value="laptop">Laptop / Gadget</option>
                                <option value="smartphone">HP</option>
                                <option value="plane">Liburan</option>
                                <option value="home">Rumah</option>
                                <option value="car">Kendaraan</option>
                                <option value="piggy-bank">Tabungan</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="goalDescription" class="form-label fw-semibold small">Deskripsi</label>
                            <textarea name="description" id="goalDescription" rows="2" class="form-control" placeholder="Catatan target tabungan..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-navy px-4">Simpan Target</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="contributionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form id="contribModalForm" method="POST" action="#">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Catat Kontribusi: <span id="contribGoalTitle"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="contribType" class="form-label fw-semibold small">Jenis Kontribusi</label>
                            <select name="type" id="contribType" class="form-select" required>
                                <option value="deposit">Setoran (+ Tabungan)</option>
                                <option value="withdraw">Penarikan (- Tabungan)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="contribDate" class="form-label fw-semibold small">Tanggal</label>
                            <input type="date" name="contribution_date" id="contribDate" class="form-control" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-12">
                            <label for="contribAmount" class="form-label fw-semibold small">Nominal (Rp)</label>
                            <input type="number" step="0.01" min="0.01" name="amount" id="contribAmount" class="form-control tabular-nums" required>
                        </div>
                        <div class="col-12">
                            <label for="contribAccount" class="form-label fw-semibold small">Rekening Sumber / Referensi (Opsional)</label>
                            <select name="account_id" id="contribAccount" class="form-select">
                                <option value="">-- Hanya Catat Kontribusi --</option>
                                @foreach ($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }} ({{ \App\Support\MoneyFormatter::rupiah($acc->current_balance) }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 d-none" id="contribTransferGroup">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="create_transfer" value="1" id="contribCreateTransfer">
                                <label class="form-check-label small" for="contribCreateTransfer">
                                    Sekaligus pindahkan saldo antar rekening (transfer ke rekening penyimpanan target)
                                </label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label for="contribNotes" class="form-label fw-semibold small">Catatan</label>
                            <textarea name="notes" id="contribNotes" rows="2" class="form-control" placeholder="Contoh: Sisihan gaji bulan ini"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-navy px-4">Simpan Kontribusi</button>
                </div>
            </form>
        </div>
    </div>
</div>
