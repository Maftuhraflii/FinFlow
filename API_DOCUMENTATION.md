# FinFlow REST API Documentation

REST API untuk aplikasi FinFlow (Laravel 10 + Sanctum). Semua respons menggunakan JSON, termasuk error.

---

## Daftar Isi

- [Konfigurasi Dasar](#konfigurasi-dasar)
- [Autentikasi](#autentikasi)
- [Format Respons](#format-respons)
- [Kode Status](#kode-status)
- [Authentication Endpoints](#authentication-endpoints)
- [Accounts Endpoints](#accounts-endpoints)
- [Categories Endpoints](#categories-endpoints)
- [Transactions Endpoints](#transactions-endpoints)
- [Dashboard Endpoint](#dashboard-endpoint)
- [Reports Endpoints](#reports-endpoints)
- [Referensi Validasi](#referensi-validasi)
- [Keamanan](#keamanan)
- [Postman](#postman)
- [Pengujian](#pengujian)

---

## Konfigurasi Dasar

| Item | Nilai |
|---|---|
| Base URL | `http://127.0.0.1:8000/api` |
| Format | `application/json` (request & response) |
| Autentikasi | `Authorization: Bearer <token>` (Laravel Sanctum) |
| Upload maksimal | 4 MB per lampiran |

Jalankan server lokal dengan:

```bash
php artisan serve
```

Semua endpoint diawali `/api`. Endpoint yang membutuhkan token akan mengembalikan `401` jika token tidak ada, salah, atau sudah dicabut.

---

## Autentikasi

1. Daftar (`POST /auth/register`) atau login (`POST /auth/login`).
2. Simpan `data.token` dari respons.
3. Kirim token pada header setiap request yang dilindungi:

```http
Authorization: Bearer 1|XyZ...abcdef
Accept: application/json
```

Token dapat dicabut dengan `POST /auth/logout`. Setelah logout, token yang sama langsung ditolak (`401`).

Registrasi otomatis membuat:
- 7 kategori pemasukan default
- 10 kategori pengeluaran default
- 1 rekening tunai ("Cash") dengan saldo awal 0

---

## Format Respons

### Sukses

```json
{
    "success": true,
    "message": "Data transaksi berhasil diambil.",
    "data": { "...": "..." }
}
```

Untuk resource yang dibuat, status `201` digunakan. Untuk endpoint yang mengembalikan pagination, `data` berisi objek paginator Laravel:

```json
{
    "success": true,
    "message": "Data transaksi berhasil diambil.",
    "data": {
        "current_page": 1,
        "data": [ { "id": 1, "title": "Gaji", "...": "..." } ],
        "first_page_url": "http://127.0.0.1:8000/api/transactions?page=1",
        "from": 1,
        "last_page": 3,
        "per_page": 10,
        "to": 10,
        "total": 25
    }
}
```

### Error

```json
{
    "success": false,
    "message": "Validasi gagal.",
    "errors": {
        "amount": ["Nominal transaksi harus lebih dari 0."]
    }
}
```

Field `errors` hanya ada untuk error validasi (`422`).

---

## Kode Status

| Kode | Arti | Contoh |
|---|---|---|
| `200` | OK | GET detail, update, delete, logout |
| `201` | Created | Register, create account/category/transaction |
| `401` | Unauthorized | Token tidak ada, invalid, atau sudah dicabut |
| `403` | Forbidden | Policy menolak akses (misalnya aturan ownership) |
| `404` | Not Found | Endpoint tidak ada, atau data milik user lain |
| `405` | Method Not Allowed | HTTP method tidak sesuai |
| `422` | Unprocessable Entity | Validasi gagal / aturan bisnis terlanggar |
| `429` | Too Many Requests | Rate limit terlampaui |
| `500` | Internal Server Error | Kesalahan server (detail tidak dibocorkan) |

> Data milik user lain sengaja dikembalikan sebagai `404`, bukan `403`, agar tidak membocorkan keberadaan resource.

---

## Authentication Endpoints

### POST `/auth/register` — Public

Mendaftarkan user baru, membuat kategori & rekening default, serta token Sanctum.

**Body**

```json
{
    "name": "Nama Lengkap",
    "email": "nama@example.com",
    "password": "Password123!",
    "password_confirmation": "Password123!"
}
```

**Respons `201`**

```json
{
    "success": true,
    "message": "Registrasi berhasil.",
    "data": {
        "user": { "id": 1, "name": "Nama Lengkap", "email": "nama@example.com" },
        "token": "1|abc...",
        "token_type": "Bearer"
    }
}
```

### POST `/auth/login` — Public

**Body**

```json
{ "email": "nama@example.com", "password": "Password123!" }
```

**Respons `200`** — sama seperti register (`data.user`, `data.token`, `data.token_type`). Email salah atau password salah → `401`.

### GET `/auth/user` — Protected

**Respons `200`**

```json
{ "success": true, "data": { "id": 1, "name": "...", "email": "..." } }
```

### POST `/auth/logout` — Protected

Menghapus token yang sedang digunakan. **Respons `200`**: `{ "success": true, "message": "Logout berhasil." }`

---

## Accounts Endpoints

Semua endpoint membutuhkan token dan hanya mengembalikan rekening milik user yang login.

### GET `/accounts`

**Query parameter (opsional)**

| Parameter | Keterangan |
|---|---|
| `search` | Cari nama/deskripsi |
| `type` | `cash`, `bank`, `ewallet`, `investment`, `other` |
| `status` | `active`, `inactive` |
| `sort_by` | `name`, `current_balance`, `initial_balance`, `created_at` (default `name`) |
| `sort_dir` | `asc`, `desc` (default `asc`) |
| `per_page` | 1–100 (default 15) |

**Respons `200`** — `data` = paginator; `meta.total_balance` dan `meta.total_initial_balance` berisi total seluruh rekening user.

### POST `/accounts`

```json
{
    "name": "Rekening Bank",
    "type": "bank",
    "initial_balance": 1000000,
    "description": "Rekening utama",
    "status": "active",
    "color": "#1e3a8a",
    "icon": "landmark"
}
```

`current_balance` dihitung dari `initial_balance` + seluruh transaksi terkait. Respons `201`.

### GET `/accounts/{id}`

**Respons `200`**

```json
{
    "success": true,
    "message": "Detail rekening berhasil diambil.",
    "data": {
        "account": { "id": 1, "name": "...", "current_balance": "1500000.00" },
        "ledger": { "...": "ringkasan buku kas rekening" }
    }
}
```

### PATCH `/accounts/{id}` (atau PUT)

Pembaruan sebagian field. Field yang tidak dikirim tetap dipakai. Mengubah `initial_balance` memicu kalkulasi ulang `current_balance`. Respons `200`.

### DELETE `/accounts/{id}`

Respons `200`. Mengembalikan `422` (`errors.account`) jika rekening masih dipakai transaksi, transfer, anggaran, atau target tabungan.

---

## Categories Endpoints

### GET `/categories`

**Query parameter**: `search`, `type` (`income`/`expense`), `sort_by` (`name`, `type`, `created_at`), `sort_dir`, `per_page` (1–100, default 50).

Setiap kategori memiliki field tambahan `is_in_use` (boolean). Respons `200`.

### POST `/categories`

```json
{
    "name": "Makanan",
    "type": "expense",
    "color": "#ef4444",
    "icon": "utensils"
}
```

Respons `201`.

### GET `/categories/{id}`

Detail kategori beserta `is_in_use`. Respons `200`.

### PATCH `/categories/{id}` (atau PUT)

Pembaruan sebagian field. Respons `200`. Mengubah `type` akan ditolak (`422`, `errors.type`) jika kategori sudah dipakai transaksi/anggaran.

### DELETE `/categories/{id}`

Respons `200`. Mengembalikan `422` (`errors.category`) jika kategori masih digunakan oleh transaksi atau anggaran. Kategori bawaan hanya disediakan otomatis untuk user baru; kategori tersebut dapat dihapus selama belum dipakai.

---

## Transactions Endpoints

Tiga jenis transaksi: `income`, `expense`, `transfer`. Semua perubahan saldo dijalankan dalam database transaction.

### GET `/transactions`

**Query parameter (opsional)**

| Parameter | Keterangan |
|---|---|
| `search` | Cari judul/catatan |
| `type` | `income`, `expense`, `transfer` |
| `category_id` | Filter kategori |
| `account_id` | Filter rekening sumber |
| `date_from`, `date_to` | Rentang tanggal (`Y-m-d`) |
| `sort_by` | `transaction_date` (default), `amount`, `created_at` |
| `sort_dir` | `asc`, `desc` (default `desc`) |
| `per_page` | 1–100 (default 10) |

Relasi yang disertakan: `category`, `account`, `destination_account`, `user`. Respons `200`.

### POST `/transactions`

**Pemasukan / Pengeluaran**

```json
{
    "title": "Gaji Bulanan",
    "type": "income",
    "amount": 5000000,
    "category_id": 1,
    "account_id": 1,
    "transaction_date": "2026-12-02",
    "payment_method": "Transfer Bank",
    "notes": "Gaji bulan ini",
    "attachment": "<file JPG/PNG/WEBP/PDF, maks 4 MB>"
}
```

- `category_id` wajib untuk `income`/`expense` dan harus bertipe sama dengan `type`.
- `destination_account_id` tidak boleh diisi untuk `income`/`expense`.

**Transfer**

```json
{
    "title": "Pindah ke Tabungan",
    "type": "transfer",
    "amount": 1000000,
    "account_id": 1,
    "destination_account_id": 2,
    "transaction_date": "2026-12-02"
}
```

- `destination_account_id` wajib, harus berbeda dengan `account_id`, dan keduanya harus milik user yang sama.
- `category_id` tidak diperlukan.

Respons `201` dengan `data` transaksi beserta relasi. Saldo sumber dan tujuan disesuaikan otomatis.

### GET `/transactions/{id}`

Detail transaksi beserta `category`, `account`, `destination_account`. Respons `200`; `404` jika bukan milik user.

### PATCH `/transactions/{id}` (atau PUT)

Mendukung **pembaruan sebagian**. Field yang tidak dikirim memakai nilai transaksi lama.

```json
{ "amount": 600000 }
```

Perubahan `type`, `amount`, `account_id`, `destination_account_id`, dan `category_id` memicu pembalikan saldo lama + penerapan saldo baru secara atomik. Respons `200`.

**Lampiran**
- `attachment`: file baru (menggantikan lampiran lama)
- `remove_attachment: true`: menghapus lampiran lama

### DELETE `/transactions/{id}`

Respons `200` dengan pesan saldo telah disesuaikan. Mengembalikan `422` (`errors.transaction`) jika transaksi terhubung dengan kontribusi tabungan; hapus melalui modul Tabungan agar target tabungan tetap sinkron.

---

## Dashboard Endpoint

### GET `/dashboard`

| Parameter | Keterangan |
|---|---|
| `month` | 1–12 (default: bulan berjalan) |
| `year` | 2000–2100 (default: tahun berjalan) |

Menggunakan `FinanceSummaryService` yang sama dengan halaman web, sehingga angkanya identik.

**Respons `200`**

```json
{
    "success": true,
    "message": "Data dashboard berhasil diambil.",
    "data": {
        "month": 12,
        "year": 2026,
        "period_label": "Desember 2026",
        "stats": {
            "total_balance": 1750000,
            "total_income": 1000000,
            "total_expense": 250000,
            "net_balance": 750000,
            "expense_rate": 25,
            "...": "..."
        },
        "expense_by_category": [ { "...": "..." } ],
        "recent_transactions": [ { "...": "..." } ],
        "charts": {
            "income_expense": [],
            "expense_category": [],
            "balance_progression": [],
            "cash_flow": []
        }
    }
}
```

---

## Reports Endpoints

Keduanya memakai `FinanceSummaryService::getReportData()`, identik dengan laporan di web.

### GET `/reports/summary`

| Parameter | Keterangan |
|---|---|
| `filter_type` | `daily`, `weekly`, `monthly` (default), `yearly`, `custom` |
| `month` | 1–12 (untuk `monthly`/`weekly`) |
| `year` | 2000–2100 |
| `date_from`, `date_to` | Wajib untuk `custom`; `date_to >= date_from` |

Respons `200` berisi `filter_type`, `period_label`, `start_date`, `end_date`, `summary` (total income, expense, net balance, transaction count), `expense_by_category`, `chart_series`. Koleksi lengkap transaksi **tidak** disertakan pada endpoint ini.

### GET `/reports/transactions`

Parameter sama seperti `/reports/summary`, ditambah: `search`, `type`, `category_id`, `account_id`, `sort_by`, `sort_dir`, `per_page` (1–100, default 15).

**Respons `200`**

```json
{
    "success": true,
    "message": "Transaksi laporan berhasil diambil.",
    "data": { "current_page": 1, "data": [ { "...": "..." } ], "total": 2 },
    "meta": {
        "period": {
            "filter_type": "monthly",
            "label": "Desember 2026",
            "start_date": "2026-12-01",
            "end_date": "2026-12-31"
        },
        "summary": { "total_income": 1000000, "total_expense": 250000, "net_balance": 750000 }
    }
}
```

---

## Referensi Validasi

### Transaksi

| Field | Aturan |
|---|---|
| `title` | wajib (PATCH: opsional), string, maks 150 |
| `type` | wajib (PATCH: opsional), salah satu `income`/`expense`/`transfer` |
| `amount` | wajib (PATCH: opsional), numerik, `0.01` – `999999999999.99` |
| `account_id` | wajib (PATCH: opsional), harus ada & milik user |
| `destination_account_id` | wajib jika `transfer`, berbeda dari `account_id`, milik user |
| `category_id` | wajib jika `income`/`expense`, milik user, tipe sesuai |
| `transaction_date` | wajib (PATCH: opsional), format tanggal valid |
| `payment_method` | opsional, string, maks 50 |
| `notes` | opsional, string, maks 1000 |
| `attachment` | opsional, file `jpg/jpeg/png/webp/pdf`, maks 4096 KB |
| `remove_attachment` | opsional, boolean |

### Rekening

| Field | Aturan |
|---|---|
| `name` | wajib (PATCH: opsional), string, maks 100 |
| `type` | wajib (PATCH: opsional), `cash`/`bank`/`ewallet`/`investment`/`other` |
| `initial_balance` | wajib (PATCH: opsional), numerik, `-999999999999.99` – `999999999999.99` |
| `description` | opsional, string, maks 500 |
| `status` | wajib (PATCH: opsional), `active`/`inactive` |
| `color` | opsional, string, maks 20 |
| `icon` | opsional, string, maks 50 |

### Kategori

| Field | Aturan |
|---|---|
| `name` | wajib (PATCH: opsional), string, maks 100 |
| `type` | wajib (PATCH: opsional), `income`/`expense` |
| `color` | wajib (PATCH: opsional), string, maks 20 |
| `icon` | wajib (PATCH: opsional), string, maks 50 |

### Dashboard & Laporan

| Field | Aturan |
|---|---|
| `month` | 1–12 |
| `year` | 2000–2100 |
| `filter_type` | `daily`/`weekly`/`monthly`/`yearly`/`custom` |
| `date_from`, `date_to` | tanggal valid; `date_to` tidak sebelum `date_from` |

---

## Keamanan

- Seluruh endpoint (kecuali register/login) menggunakan middleware `auth:sanctum`.
- Setiap resource divalidasi kepemilikannya (`user_id`) sebelum dibaca/diubah/dihapus; resource milik user lain menghasilkan `404`.
- `AccountPolicy` dan `CategoryPolicy` mengatur izin create/update/delete (`403` jika ditolak).
- Semua input melalui FormRequest; validasi gagal dikembalikan sebagai JSON `422`.
- `Handler.php` mengubah error API menjadi JSON konsisten dan tidak membocorkan stack trace/query.
- Middleware `ForceJsonResponse` memaksa header `Accept: application/json` untuk semua request `/api/*`.
- Perubahan saldo dan lampiran berada dalam `DB::transaction`; file lampiran dibersihkan jika transaksi gagal.
- Password di-hash dengan `Hash::make`; field sensitif tidak dikembalikan dalam respons.
- Tidak ada kolom `balance`; saldo rekening menggunakan `initial_balance` dan `current_balance`.

---

## Postman

Dua file tersedia di folder `postman/`:

| File | Keterangan |
|---|---|
| `FinFlow REST API.postman_collection.json` | 26 request dalam 6 folder: Authentication, Accounts, Categories, Transactions, Dashboard, Reports |
| `FinFlow Local Environment.postman_environment.json` | Variable `base_url`, `token`, `transaction_id`, `account_id`, `category_id`, `destination_account_id`, `month`, `year` |

**Langkah:**
1. Import kedua file ke Postman.
2. Pilih environment **FinFlow Local Environment**.
3. Jalankan `Authentication › Register` atau `Login`. Test script otomatis menyimpan token ke variable `token`.
4. Jalankan `Accounts › Create Account` dan `Categories › Create Category` untuk mengisi `account_id` dan `category_id`.
5. Untuk `Transactions › Create Transfer`, isi variable `destination_account_id` dengan ID rekening lain milik user yang sama (harus berbeda dari `account_id`).
6. Jalankan request Transactions, Dashboard, dan Reports.

Tidak ada kredensial nyata di dalam collection. Ganti email/password contoh pada request Login dengan user uji Anda.

---

## Pengujian

```bash
php artisan test
```

Tests dijalankan pada database MySQL terpisah `personal_finance_tracker_testing` ( dikonfigurasi di `phpunit.xml`), bukan database development/produksi. SQLite tidak dipakai karena ekstensi `pdo_sqlite` tidak tersedia pada instalasi PHP ini.

Cakupan:
- Autentikasi: register, login, profil, logout/revoke, token invalid/missing, validasi JSON.
- Transaksi: pagination/filter/search/sort, income/expense/transfer, detail & relasi, PATCH sebagian + penyesuaian saldo, delete + reversal, perlindungan transaksi tertaut tabungan, upload lampiran, isolasi antar user.
- Rekening & kategori: CRUD, PATCH sebagian, kalkulasi ulang saldo, perlindungan data yang masih dipakai, isolasi antar user, validasi.
- Dashboard & laporan: kesesuaian angka dengan `FinanceSummaryService`, scope user, validasi filter.
