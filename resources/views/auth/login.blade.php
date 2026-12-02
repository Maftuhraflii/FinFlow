@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="ff-auth-card row g-0">
    <div class="col-lg-5 ff-auth-brand-panel d-none d-lg-flex">
        <div>
            <div class="d-flex align-items-center gap-3 mb-4">
                <span class="ff-brand-mark" style="width:46px;height:46px;">
                    <i data-lucide="wallet-cards" style="width:24px;height:24px;"></i>
                </span>
                <div>
                    <div class="fw-bold fs-4 lh-1">FinFlow</div>
                    <div class="small text-white-50">Personal Finance Management</div>
                </div>
            </div>
            <h2 class="h3 fw-bold mb-3">Kendalikan Arus Kas Pribadi Anda dengan Presisi.</h2>
            <p class="text-white-50 small lh-lg mb-4">
                Catat pemasukan, pengeluaran, transfer antar rekening, pantau anggaran bulanan, dan wujudkan target tabungan Anda dalam satu dasbor terintegrasi.
            </p>
        </div>

        <div class="d-flex flex-column gap-3 small">
            <div class="d-flex align-items-center gap-2 text-white-75">
                <i data-lucide="check-circle-2" style="width:17px;height:17px;color:#38bdf8;"></i>
                <span>Perhitungan saldo otomatis & konsisten</span>
            </div>
            <div class="d-flex align-items-center gap-2 text-white-75">
                <i data-lucide="check-circle-2" style="width:17px;height:17px;color:#38bdf8;"></i>
                <span>Peringatan anggaran & estimasi target tabungan</span>
            </div>
            <div class="d-flex align-items-center gap-2 text-white-75">
                <i data-lucide="check-circle-2" style="width:17px;height:17px;color:#38bdf8;"></i>
                <span>Laporan lengkap dengan ekspor PDF & Excel</span>
            </div>
        </div>
    </div>

    <div class="col-lg-7 p-4 p-sm-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1">Masuk ke Akun</h1>
                <p class="text-secondary small mb-0">Kelola keuangan pribadi Anda hari ini.</p>
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-action="toggle-theme" aria-label="Ganti Tema">
                <i data-lucide="sun" data-theme-icon="dark" class="d-none" style="width:16px;height:16px;"></i>
                <i data-lucide="moon" data-theme-icon="light" style="width:16px;height:16px;"></i>
            </button>
        </div>

        @if (session('success'))
            <div class="alert alert-success small border-0 mb-3">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger small border-0 mb-3">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf
            <div class="mb-3">
                <label for="email" class="form-label fw-semibold small">Alamat Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i data-lucide="mail" style="width:16px;height:16px;"></i></span>
                    <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus>
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label fw-semibold small">Kata Sandi</label>
                <div class="input-group">
                    <span class="input-group-text"><i data-lucide="lock" style="width:16px;height:16px;"></i></span>
                    <input type="password" name="password" id="password" class="form-control" placeholder="Masukkan kata sandi" required>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                    <label class="form-check-label small" for="remember">Ingat saya</label>
                </div>
            </div>

            <button type="submit" class="btn btn-navy w-100 py-2 mb-3">
                Masuk ke Dashboard
            </button>
        </form>

        <div class="text-center small text-secondary mb-3">
            Belum punya akun? <a href="{{ route('register') }}" class="fw-semibold text-decoration-none">Daftar sekarang</a>
        </div>

        <!-- <div class="p-3 rounded-3 border bg-body-tertiary small">
            <div class="fw-semibold mb-1 d-flex align-items-center gap-1">
                <i data-lucide="info" style="width:14px;height:14px;"></i>
                Akun Demo Siap Pakai
            </div>
            <div class="text-secondary">
                Email: <code>demo@finflow.test</code> &middot; Sandi: <code>password123</code>
            </div>
        </div> -->
    </div>
</div>\
@endsection
