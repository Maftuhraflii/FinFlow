Nama    : Maftuh Rafly Ramadhan
NPM     : 2371020088
Kelas   : D

# FinFlow — Aplikasi Keuangan Pribadi

FinFlow adalah aplikasi manajemen keuangan pribadi berbasis **Laravel 10** dengan antarmuka web (Blade) dan REST API lengkap menggunakan **Laravel Sanctum**.

## Fitur

- **Autentikasi** — registrasi, login, profil, logout, token Sanctum (web & API)
- **Transaksi** — pemasukan, pengeluaran, transfer antar rekening, lampiran bukti, filter & pencarian
- **Rekening** — pengelolaan saldo awal/saldo berjalan dengan kalkulasi otomatis
- **Kategori** — kategori pemasukan/pengeluaran dengan kategori bawaan untuk user baru
- **Anggaran & Tabungan** — perencanaan anggaran dan target tabungan
- **Dashboard & Laporan** — ringkasan keuangan, grafik, ekspor PDF/Excel
- **REST API** — 26 endpoint terdokumentasi untuk integrasi aplikasi eksternal

## Teknologi

| Komponen | Versi |
|---|---|
| PHP | 8.1.10 |
| Laravel | 10.50.2 |
| Database | MySQL |
| Autentikasi API | Laravel Sanctum 3.3 |
| Testing | PHPUnit / Laravel Test |

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Konfigurasi koneksi MySQL di `.env`, lalu:

```bash
php artisan migrate
php artisan serve
```

Aplikasi web: `http://127.0.0.1:8000`

REST API: `http://127.0.0.1:8000/api`

## REST API

Dokumentasi lengkap ada di [`API_DOCUMENTATION.md`](API_DOCUMENTATION.md).

Ringkasan endpoint:

| Grup | Endpoint |
|---|---|
| Authentication | `POST /api/auth/register`, `POST /api/auth/login`, `GET /api/auth/user`, `POST /api/auth/logout` |
| Accounts | `GET/POST /api/accounts`, `GET/PATCH/DELETE /api/accounts/{id}` |
| Categories | `GET/POST /api/categories`, `GET/PATCH/DELETE /api/categories/{id}` |
| Transactions | `GET/POST /api/transactions`, `GET/PATCH/DELETE /api/transactions/{id}` |
| Dashboard | `GET /api/dashboard` |
| Reports | `GET /api/reports/summary`, `GET /api/reports/transactions` |

Semua endpoint (kecuali register/login) membutuhkan header:

```http
Authorization: Bearer <token>
Accept: application/json
```

### Postman

Import file berikut ke Postman:

- `postman/FinFlow REST API.postman_collection.json`
- `postman/FinFlow Local Environment.postman_environment.json`

Pilih environment **FinFlow Local Environment**, lalu jalankan Login untuk mengisi variable `token` secara otomatis.

## Pengujian

```bash
php artisan test
```

Tests menggunakan database terpisah `personal_finance_tracker_testing` yang ditentukan di `phpunit.xml`. **Jangan** menjalankan test pada database development/produksi.

> Catatan: ekstensi PHP `pdo_sqlite` tidak tersedia di lingkungan ini, sehingga test memakai MySQL dengan schema khusus.

## Struktur Penting

```
app/
├── Http/
│   ├── Controllers/Api/     # Controller REST API
│   ├── Requests/            # FormRequest validasi (termasuk PATCH sebagian)
│   └── Middleware/          # ForceJsonResponse
├── Services/
│   ├── Transactions/        # TransactionService + strategy income/expense/transfer
│   ├── FinanceSummaryService.php  # Sumber angka dashboard & laporan (web + API)
│   ├── AccountService.php
│   ├── CategoryService.php
│   └── ...
├── Exceptions/Handler.php   # Respons error JSON konsisten untuk /api/*
└── Models/                  # Account, Category, Transaction, dll.
routes/
├── web.php
└── api.php
tests/Feature/Api/           # Feature test REST API
postman/                     # Collection & environment Postman
API_DOCUMENTATION.md
FINAL_AUDIT_REPORT.md
```

## Catatan Keamanan

- Gunakan `Hash::make` untuk password; jangan pernah menyimpan password plaintext.
- Token Sanctum dapat dicabut kapan saja lewat logout.
- Setiap data (rekening, kategori, transaksi) terikat pada `user_id` dan divalidasi kepemilikannya.
- Lampiran dibatasi maksimal 4 MB dengan tipe `jpg/jpeg/png/webp/pdf`.
- Jangan commit file `.env` atau kredensial nyata ke repository.

## Lisensi

Proyek internal FinFlow.
