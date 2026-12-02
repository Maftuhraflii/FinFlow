@extends('layouts.guest')

@section('title', 'Daftar Akun')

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
            <h2 class="h3 fw-bold mb-3">Mulai Perjalanan Finansial Lebih Terstruktur.</h2>
            <p class="text-white-50 small lh-lg">
                Setelah mendaftar, kategori pemasukan, kategori pengeluaran, dan dompet tunai default akan disiapkan otomatis untuk Anda.
            </p>
        </div>

        <div class="small text-white-50">
            Data keuangan setiap pengguna terisolasi dengan aman dan terenkripsi.
        </div>
    </div>

    <div class="col-lg-7 p-4 p-sm-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1">Buat Akun Baru</h1>
                <p class="text-secondary small mb-0">Gratis dan langsung siap digunakan.</p>
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-action="toggle-theme" aria-label="Ganti Tema">
                <i data-lucide="sun" data-theme-icon="dark" class="d-none" style="width:16px;height:16px;"></i>
                <i data-lucide="moon" data-theme-icon="light" style="width:16px;height:16px;"></i>
            </button>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger small border-0 mb-3">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('register.store') }}">
            @csrf
            <div class="mb-3">
                <label for="name" class="form-label fw-semibold small">Nama Lengkap</label>
                <div class="input-group">
                    <span class="input-group-text"><i data-lucide="user" style="width:16px;height:16px;"></i></span>
                    <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" placeholder="Contoh: Budi Santoso" required autofocus>
                </div>
            </div>

            <div class="mb-3">
                <label for="email" class="form-label fw-semibold small">Alamat Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i data-lucide="mail" style="width:16px;height:16px;"></i></span>
                    <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" placeholder="nama@email.com" required>
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label fw-semibold small">Kata Sandi</label>
                <div class="input-group">
                    <span class="input-group-text"><i data-lucide="lock" style="width:16px;height:16px;"></i></span>
                    <input type="password" name="password" id="password" class="form-control" placeholder="Minimal 8 karakter" required>
                </div>
            </div>

            <div class="mb-4">
                <label for="password_confirmation" class="form-label fw-semibold small">Konfirmasi Kata Sandi</label>
                <div class="input-group">
                    <span class="input-group-text"><i data-lucide="shield-check" style="width:16px;height:16px;"></i></span>
                    <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" placeholder="Ulangi kata sandi" required>
                </div>
            </div>

            <button type="submit" class="btn btn-navy w-100 py-2 mb-3">
                Daftar & Masuk
            </button>
        </form>

        <div class="text-center small text-secondary">
            Sudah punya akun? <a href="{{ route('login') }}" class="fw-semibold text-decoration-none">Masuk di sini</a>
        </div>
    </div>
</div>
@endsection
