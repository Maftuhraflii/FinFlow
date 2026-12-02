@extends('layouts.app')

@section('title', 'Detail Target — ' . $goal->name)
@section('page_title', $goal->name)
@section('page_subtitle', 'Riwayat kontribusi & estimasi pencapaian target tabungan')

@section('topbar_actions')
    <div class="d-flex gap-2">
        <button type="button"
                class="btn btn-navy btn-sm"
                data-bs-toggle="modal"
                data-bs-target="#contributionModal"
                data-contrib-url="{{ route('savings.contributions.store', $goal) }}"
                data-goal-name="{{ $goal->name }}"
                data-has-goal-account="{{ $goal->account_id ? '1' : '0' }}">
            <i data-lucide="plus" class="me-1" style="width:15px;height:15px;"></i>
            Catat Kontribusi
        </button>
        <a href="{{ route('savings.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>
@endsection

@section('content')
<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="ff-card p-4 h-100">
            <div class="d-flex align-items-center gap-3 mb-3">
                <span class="ff-icon-chip" style="background:{{ $goal->color }};width:48px;height:48px;">
                    <i data-lucide="{{ $goal->icon ?: 'target' }}" style="width:22px;height:22px;"></i>
                </span>
                <div>
                    <h2 class="h5 fw-bold mb-0">{{ $goal->name }}</h2>
                    <span class="badge {{ $goal->status === 'completed' ? 'text-bg-success' : 'text-bg-primary' }} mt-1">{{ $goal->status_label }}</span>
                </div>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-secondary">Progress Pencapaian</span>
                    <span class="fw-bold tabular-nums">{{ $goal->progress_percentage }}%</span>
                </div>
                <div class="progress" style="height: 12px;">
                    <div class="progress-bar" style="width: {{ $goal->progress_percentage }}%; background-color: {{ $goal->color }};"></div>
                </div>
            </div>

            <div class="row g-3 small mb-3">
                <div class="col-6">
                    <div class="text-secondary">Terkumpul</div>
                    <div class="fs-5 fw-bold tabular-nums text-success">{{ \App\Support\MoneyFormatter::rupiah($goal->current_amount) }}</div>
                </div>
                <div class="col-6">
                    <div class="text-secondary">Target Nominal</div>
                    <div class="fs-5 fw-bold tabular-nums">{{ \App\Support\MoneyFormatter::rupiah($goal->target_amount) }}</div>
                </div>
                <div class="col-6">
                    <div class="text-secondary">Kekurangan</div>
                    <div class="fw-semibold tabular-nums">{{ \App\Support\MoneyFormatter::rupiah($goal->remaining_amount) }}</div>
                </div>
                <div class="col-6">
                    <div class="text-secondary">Rekening Penyimpanan</div>
                    <div class="fw-semibold">{{ $goal->account?->name ?: 'Tidak ditautkan' }}</div>
                </div>
                <div class="col-6">
                    <div class="text-secondary">Tanggal Mulai</div>
                    <div class="fw-semibold">{{ $goal->start_date->format('d M Y') }}</div>
                </div>
                <div class="col-6">
                    <div class="text-secondary">Tanggal Target</div>
                    <div class="fw-semibold">{{ $goal->target_date ? $goal->target_date->format('d M Y') : '-' }}</div>
                </div>
            </div>

            <div class="p-3 rounded-3 bg-body-tertiary small">
                <div class="fw-semibold mb-1 d-flex align-items-center gap-1">
                    <i data-lucide="sparkles" style="width:15px;height:15px;" class="text-primary"></i>
                    Estimasi Pencapaian
                </div>
                <div class="text-secondary">{{ $estimation['status_text'] }}</div>
                @if (!$estimation['is_completed'] && $estimation['monthly_rate'] > 0)
                    <div class="text-secondary mt-1">
                        Rata-rata setoran: <strong>{{ \App\Support\MoneyFormatter::rupiah($estimation['monthly_rate']) }}/bulan</strong>
                        @if ($estimation['required_monthly'] > 0)
                            &middot; Kebutuhan ideal: <strong>{{ \App\Support\MoneyFormatter::rupiah($estimation['required_monthly']) }}/bulan</strong>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="ff-card overflow-hidden h-100">
            <div class="p-4 border-bottom">
                <h2 class="h6 fw-bold mb-0">Riwayat Kontribusi Tabungan</h2>
                <div class="small text-secondary">{{ $goal->contributions->count() }} catatan setoran / penarikan</div>
            </div>

            @if ($goal->contributions->isEmpty())
                <div class="ff-empty-state">
                    <span class="ff-empty-icon"><i data-lucide="coins"></i></span>
                    <div class="fw-semibold">Belum Ada Kontribusi</div>
                    <p class="small text-secondary mb-0">Klik "Catat Kontribusi" untuk menambahkan setoran tabungan.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table ff-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Rekening</th>
                                <th>Catatan</th>
                                <th class="text-end">Nominal</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($goal->contributions as $c)
                                <tr>
                                    <td class="small text-secondary">{{ $c->contribution_date->format('d M Y') }}</td>
                                    <td>
                                        <span class="ff-badge {{ $c->type === 'deposit' ? 'ff-badge-income' : 'ff-badge-expense' }}">
                                            {{ $c->type_label }}
                                        </span>
                                    </td>
                                    <td class="small">
                                        {{ $c->account?->name ?: '-' }}
                                        @if ($c->transaction_id)
                                            <span class="badge text-bg-light border ms-1">Transfer</span>
                                        @endif
                                    </td>
                                    <td class="small text-secondary">{{ $c->notes ?: '-' }}</td>
                                    <td class="text-end fw-bold tabular-nums {{ $c->type === 'deposit' ? 'text-success' : 'text-danger' }}">
                                        {{ $c->type === 'deposit' ? '+' : '-' }}{{ \App\Support\MoneyFormatter::rupiah($c->amount) }}
                                    </td>
                                    <td class="text-end">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger"
                                                data-confirm-delete
                                                data-action="{{ route('savings.contributions.destroy', [$goal, $c]) }}"
                                                data-message="Hapus catatan kontribusi ini? Saldo terkumpul target tabungan akan diperbarui.">
                                            <i data-lucide="trash-2" style="width:14px;height:14px;"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('modals')
@include('savings.partials.modals')
@endpush

@push('scripts')
@include('savings.partials.scripts')
@endpush
