@extends('layouts.app')

@section('title', 'Pengaturan & Profil')
@section('page_title', 'Pengaturan & Profil')
@section('page_subtitle', 'Kelola profil pengguna, keamanan kata sandi, dan preferensi tema tampilan')

@section('content')
<div class="row g-4">
    {{-- Profile Information --}}
    <div class="col-lg-6">
        <div class="ff-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3 pb-3 border-bottom d-flex align-items-center gap-2">
                <i data-lucide="user" style="width:18px;height:18px;"></i>
                Informasi Profil
            </h2>

            <div class="d-flex align-items-center gap-3 mb-4">
                @if ($user->avatar_url)
                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="ff-avatar ff-avatar-lg">
                @else
                    <span class="ff-avatar ff-avatar-lg">{{ $user->initials }}</span>
                @endif
                <div>
                    <div class="fw-bold fs-6">{{ $user->name }}</div>
                    <div class="small text-secondary mb-2">{{ $user->email }}</div>
                    @if ($user->avatar_path)
                        <form method="POST" action="{{ route('settings.avatar.destroy') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm">Hapus Foto Profil</button>
                        </form>
                    @endif
                </div>
            </div>

            <form method="POST" action="{{ route('settings.profile.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="profileName" class="form-label fw-semibold small">Nama Lengkap</label>
                    <input type="text" name="name" id="profileName" class="form-control" value="{{ old('name', $user->name) }}" required>
                </div>

                <div class="mb-3">
                    <label for="profileEmail" class="form-label fw-semibold small">Alamat Email</label>
                    <input type="email" name="email" id="profileEmail" class="form-control" value="{{ old('email', $user->email) }}" required>
                </div>

                <div class="mb-4">
                    <label for="profileAvatar" class="form-label fw-semibold small">Foto Profil Baru (Opsional)</label>
                    <input type="file" name="avatar" id="profileAvatar" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                    <div class="form-text">Format JPG, PNG, atau WEBP maksimal 2 MB.</div>
                </div>

                <button type="submit" class="btn btn-navy px-4">Simpan Perubahan Profil</button>
            </form>
        </div>
    </div>

    {{-- Security & Theme Preferences --}}
    <div class="col-lg-6 d-flex flex-column gap-4">
        <div class="ff-card p-4">
            <h2 class="h6 fw-bold mb-3 pb-3 border-bottom d-flex align-items-center gap-2">
                <i data-lucide="key-round" style="width:18px;height:18px;"></i>
                Ubah Kata Sandi
            </h2>

            <form method="POST" action="{{ route('settings.password.update') }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="current_password" class="form-label fw-semibold small">Kata Sandi Saat Ini</label>
                    <input type="password" name="current_password" id="current_password" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label for="new_password" class="form-label fw-semibold small">Kata Sandi Baru</label>
                    <input type="password" name="password" id="new_password" class="form-control" placeholder="Minimal 8 karakter" required>
                </div>

                <div class="mb-4">
                    <label for="new_password_confirmation" class="form-label fw-semibold small">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" name="password_confirmation" id="new_password_confirmation" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-navy px-4">Perbarui Kata Sandi</button>
            </form>
        </div>

        <div class="ff-card p-4">
            <h2 class="h6 fw-bold mb-3 pb-3 border-bottom d-flex align-items-center gap-2">
                <i data-lucide="palette" style="width:18px;height:18px;"></i>
                Preferensi Tema Tampilan
            </h2>
            <p class="small text-secondary mb-3">
                Pilih mode tampilan terang, gelap, atau ikuti pengaturan sistem perangkat Anda secara otomatis.
            </p>
            <div class="btn-group w-100" role="group" aria-label="Pilih Tema">
                <button type="button" class="btn btn-outline-primary d-flex align-items-center justify-content-center gap-2" data-theme-choice="system">
                    <i data-lucide="monitor" style="width:16px;height:16px;"></i>
                    Sistem
                </button>
                <button type="button" class="btn btn-outline-primary d-flex align-items-center justify-content-center gap-2" data-theme-choice="light">
                    <i data-lucide="sun" style="width:16px;height:16px;"></i>
                    Light Mode
                </button>
                <button type="button" class="btn btn-outline-primary d-flex align-items-center justify-content-center gap-2" data-theme-choice="dark">
                    <i data-lucide="moon" style="width:16px;height:16px;"></i>
                    Dark Mode
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
