@extends('layouts.app')

@section('title', 'Tabungan & Target Keuangan')
@section('page_title', 'Tabungan & Target Keuangan')
@section('page_subtitle', 'Rencanakan tujuan finansial, catat kontribusi, dan pantau estimasi pencapaian')

@section('topbar_actions')
    <button type="button"
            class="btn btn-navy btn-sm d-inline-flex align-items-center gap-1 px-3"
            data-bs-toggle="modal"
            data-bs-target="#savingsGoalModal"
            data-goal-modal="create"
            data-store-url="{{ route('savings.store') }}">
        <i data-lucide="plus" style="width:16px;height:16px;"></i>
        <span>Tambah Target</span>
    </button>
@endsection

@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="ff-card p-3">
            <div class="small text-secondary">Total Terkumpul</div>
            <div class="fs-5 fw-bold tabular-nums text-success mt-1">{{ \App\Support\MoneyFormatter::rupiah($totalSaved) }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="ff-card p-3">
            <div class="small text-secondary">Total Target</div>
            <div class="fs-5 fw-bold tabular-nums text-primary mt-1">{{ \App\Support\MoneyFormatter::rupiah($totalTarget) }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="ff-card p-3">
            <div class="small text-secondary">Progress Keseluruhan</div>
            <div class="fs-5 fw-bold tabular-nums mt-1">{{ $overallProgress }}%</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="ff-card p-3">
            <div class="small text-secondary">Target Tercapai</div>
            <div class="fs-5 fw-bold tabular-nums mt-1">{{ $completedCount }} / {{ $goalItems->count() }}</div>
        </div>
    </div>
</div>

@if ($goalItems->isEmpty())
    <div class="ff-card ff-empty-state">
        <span class="ff-empty-icon"><i data-lucide="piggy-bank"></i></span>
        <h2 class="h6 fw-bold">Belum Ada Target Tabungan</h2>
        <p class="small text-secondary mb-3">Buat target seperti Dana Darurat, Membeli Laptop, atau Liburan.</p>
        <button type="button" class="btn btn-navy btn-sm px-3" data-bs-toggle="modal" data-bs-target="#savingsGoalModal" data-goal-modal="create" data-store-url="{{ route('savings.store') }}">
            Buat Target Pertama
        </button>
    </div>
@else
    <div class="row g-4">
        @foreach ($goalItems as $item)
            @php
                $goal = $item['goal'];
                $est = $item['estimation'];
            @endphp
            <div class="col-md-6 col-xl-4">
                <div class="ff-card ff-card-hover p-4 h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="ff-icon-chip" style="background:{{ $goal->color }};">
                                <i data-lucide="{{ $goal->icon ?: 'target' }}" style="width:18px;height:18px;"></i>
                            </span>
                            <div>
                                <a href="{{ route('savings.show', $goal) }}" class="h6 fw-bold mb-0 text-decoration-none text-body">
                                    {{ $goal->name }}
                                </a>
                                <div class="small text-secondary">
                                    {{ $goal->account ? 'Rekening: ' . $goal->account->name : 'Tabungan Umum' }}
                                </div>
                            </div>
                        </div>
                        <span class="badge {{ $goal->status === 'completed' ? 'text-bg-success' : ($goal->status === 'paused' ? 'text-bg-secondary' : 'text-bg-primary') }}">
                            {{ $goal->status_label }}
                        </span>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-secondary">Progress</span>
                            <span class="fw-bold tabular-nums">{{ $goal->progress_percentage }}%</span>
                        </div>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar" style="width: {{ $goal->progress_percentage }}%; background-color: {{ $goal->color }};"></div>
                        </div>
                    </div>

                    <div class="row g-2 small mb-3">
                        <div class="col-6">
                            <div class="text-secondary">Terkumpul</div>
                            <div class="fw-bold tabular-nums text-success">{{ \App\Support\MoneyFormatter::rupiah($goal->current_amount) }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-secondary">Target</div>
                            <div class="fw-bold tabular-nums">{{ \App\Support\MoneyFormatter::rupiah($goal->target_amount) }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-secondary">Sisa Target</div>
                            <div class="fw-semibold tabular-nums">{{ \App\Support\MoneyFormatter::rupiah($goal->remaining_amount) }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-secondary">Target Tanggal</div>
                            <div class="fw-semibold">{{ $goal->target_date ? $goal->target_date->format('d M Y') : '-' }}</div>
                        </div>
                    </div>

                    <div class="p-2 rounded-3 bg-body-tertiary small text-secondary mb-3 d-flex align-items-center gap-2">
                        <i data-lucide="sparkles" style="width:15px;height:15px;" class="flex-shrink-0 text-primary"></i>
                        <span>{{ $est['status_text'] }}</span>
                    </div>

                    <div class="mt-auto pt-3 border-top d-flex flex-wrap gap-2">
                        <button type="button"
                                class="btn btn-navy btn-sm flex-grow-1"
                                data-bs-toggle="modal"
                                data-bs-target="#contributionModal"
                                data-contrib-url="{{ route('savings.contributions.store', $goal) }}"
                                data-goal-name="{{ $goal->name }}"
                                data-has-goal-account="{{ $goal->account_id ? '1' : '0' }}">
                            <i data-lucide="plus-circle" class="me-1" style="width:14px;height:14px;"></i>
                            Kontribusi
                        </button>
                        <a href="{{ route('savings.show', $goal) }}" class="btn btn-outline-secondary btn-sm" title="Detail & Riwayat">
                            <i data-lucide="history" style="width:14px;height:14px;"></i>
                        </a>
                        <button type="button"
                                class="btn btn-outline-primary btn-sm"
                                title="Edit"
                                data-bs-toggle="modal"
                                data-bs-target="#savingsGoalModal"
                                data-goal-modal="edit"
                                data-update-url="{{ route('savings.update', $goal) }}"
                                data-name="{{ $goal->name }}"
                                data-target-amount="{{ (float) $goal->target_amount }}"
                                data-start-date="{{ $goal->start_date->format('Y-m-d') }}"
                                data-target-date="{{ $goal->target_date?->format('Y-m-d') }}"
                                data-account-id="{{ $goal->account_id }}"
                                data-status="{{ $goal->status }}"
                                data-color="{{ $goal->color }}"
                                data-icon="{{ $goal->icon }}"
                                data-description="{{ $goal->description }}">
                            <i data-lucide="pencil" style="width:14px;height:14px;"></i>
                        </button>
                        <button type="button"
                                class="btn btn-outline-danger btn-sm"
                                title="Hapus"
                                data-confirm-delete
                                data-action="{{ route('savings.destroy', $goal) }}"
                                data-message="Hapus target tabungan '{{ $goal->name }}' beserta seluruh riwayat kontribusinya?">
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
@include('savings.partials.modals')
@endpush

@push('scripts')
@include('savings.partials.scripts')
@endpush
