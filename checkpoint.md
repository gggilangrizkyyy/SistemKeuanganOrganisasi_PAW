# Checkpoint Pengerjaan — YAKUSA (Yakin Kas Selalu Aman)

**Sumber acuan:** `PRD.md` (Bab 1–18) dan `design.md` (Design System UI)
**Tenggat:** 10 Desember 2026 · **Tim:** 6 anggota · **Status awal:** repository masih kosong (baru berisi PRD + design)

Dokumen ini adalah papan kendali pengerjaan. Setiap fase punya tujuan, daftar tugas, dan **Definition of Done (DoD)**. Centang `[x]` hanya bila DoD fase terpenuhi dan sudah di-merge ke `develop`.

**Legenda status**

| Simbol | Arti |
| --- | --- |
| `[ ]` | Belum dikerjakan |
| `[~]` | Sedang dikerjakan (tulis nama di kolom Catatan) |
| `[x]` | Selesai & terverifikasi |
| `[!]` | Terhambat (tulis alasan) |

**Konvensi penulisan tugas:** `[ID PRD] — tugas` mis. `[FR-04] — validasi MIME + ekstensi`.

---

## 0. Ringkasan Fase

| Fase | Nama | Fokus utama | Rujukan PRD | Estimasi |
| --- | --- | --- | --- | --- |
| F0 | Fondasi proyek & kesepakatan tim | Repo, Git flow, struktur folder, keputusan teknis | 13.3, 15.2, 16 | 0,5 hari |
| F1 | Bootstrap aplikasi Laravel + Docker lokal | Laravel 12, Breeze, Bootstrap 5, design token | 13.2, 13.5, design 2–3 | 1 hari |
| F2 | Skema database, model, seeder | 6 tabel domain, relasi, constraint, data fiktif | 10.1–10.4 | 1,5 hari |
| F3 | Autentikasi, role, otorisasi | Login/logout, `EnsureRole`, Policy, 403 | FR-08, 5.3, NFR-S03 | 1 hari |
| F4 | Layout aplikasi & komponen UI | Navbar, tema, KPI card, badge, tabel, form | design 3–5, FR-10 | 1,5 hari |
| F5 | Modul Kategori (CRUD) | FR-01, BR-06, aktif/nonaktif | FR-01, EP-04–08 | 1 hari |
| F6 | Modul Transaksi (CRUD + status) | FR-02, FR-03, BR-01/02/10/11/12 | FR-02, FR-03, EP-09–14 | 2 hari |
| F7 | Bukti transaksi (upload aman + pratinjau) | FR-04, BR-07, disk privat | FR-04, 8.5, EP-15–17 | 1,5 hari |
| F8 | Verifikasi & state machine | FR-05, BR-03/08/09, audit transisi | FR-05, 8.2, EP-18–20 | 1,5 hari |
| F9 | Saldo otomatis & dashboard | FR-06, BR-04, BalanceService, KPI | FR-06, 8.4, PG-02 | 1 hari |
| F10 | Laporan & grafik | FR-07, Chart.js, periode, empty state | FR-07, PG-09, design 4.6 | 1,5 hari |
| F11 | Audit trail | FR-11, Observer, halaman log + filter | FR-11, EP-22 | 1,5 hari |
| F12 | Pencarian & filter lanjutan | FR-09, paginasi 15, query string | FR-09, EP-09 | 0,5 hari |
| F13 | Responsif, dark mode, aksesibilitas | 360/768/≥1200 px, WCAG AA, focus ring | FR-10, NFR-05, design 5–6 | 1 hari |
| F14 | Pengujian otomatis & manual | TC-01…TC-25, TC-S, TC-D, TC-N | Bab 14 | 2 hari |
| F15 | Deployment VPS + HTTPS | Dockerfile, compose, Caddy, volume | 13.5, DEP-01–09 | 1,5 hari |
| F16 | Dokumentasi & presentasi | README, docs/*, latihan 3 menit | NFR-08, 15.1 | 1 hari |
| F17 | Opsional (Could) | Ekspor PDF/CSV, profil, ganti password | FR-12, 4 | hanya bila Must lulus |

> **Aturan urutan:** F0 → F1 → F2 wajib berurutan. F3 dan F4 boleh paralel setelah F2. F5–F8 paralel per anggota setelah F3+F4. F9 bergantung pada F6+F8. F10 bergantung pada F9. F11 bergantung pada F6. F14 mengikuti setiap fase (test ditulis bersamaan, bukan di akhir).

---

## F0 — Fondasi Proyek & Kesepakatan Tim

**Tujuan:** semua anggota punya lingkungan dan aturan kerja yang sama sebelum menulis fitur.

- [~] **Keputusan terbuka dikonfirmasi** ke dosen/tim: Q-01 (struktur folder), Q-02 (VPS/domain), Q-03 (ekspor), Q-04 (jumlah akun), Q-05 (verifikasi ulang), Q-09 (tanggal mulai) — catat jawabannya di bagian **Catatan Keputusan** di bawah. *Sementara memakai default PRD: struktur `src/` + `database/`, satu akun per role, FR-12 ditunda.*
- [x] Buat repo GitHub + branch permanen `main` dan `develop` (dibuat 3 Des 2026). **Sisa manual:** aktifkan branch protection untuk `main` dan `develop` di GitHub Settings → Branches (butuh akses web; `gh` tidak terpasang).
- [x] Buat `README.md` awal (nama proyek, stack, struktur, prasyarat, akun demo, pembagian anggota).
- [x] Buat `.gitignore` (`.env`, `vendor/`, `node_modules/`, storage runtime, bukti privat) dan `.env.example` tanpa secret.
- [x] Buat struktur folder sesuai PRD 13.3: `src/` (Laravel), `database/` (artefak DB), `docker/`, `docs/`, plus `.github/`.
- [x] Sepakati konvensi commit (`feat|fix|docs|test|refactor|chore: ringkasan`) dan format PR (ID FR, cara uji, screenshot) — lihat `CONTRIBUTING.md` + `.github/pull_request_template.md`.
- [x] Sepakati Definition of Done: jalan di Docker lokal, AC lulus, test ditulis, PR di-review 1 orang — lihat `CONTRIBUTING.md` §6.
- [x] Tentukan 1 pemilik `routes/web.php` per bagian + komentar pemisah (mitigasi R-03) — lihat `CONTRIBUTING.md` §5.
- [x] Siapkan daftar akun uji: `bendahara@yakusa.test`, `ketua@yakusa.test` (data fiktif, BR-13) — ada di `README.md` dan `.env.example`.

**Berkas yang dihasilkan F0:** `README.md`, `CONTRIBUTING.md`, `.gitignore`, `.env.example`, `.editorconfig`, `.github/pull_request_template.md`, `src/README.md`, `database/README.md`, `docker/README.md`, `docs/deployment.md`, `docs/testing.md`.

**DoD F0:** semua anggota bisa clone, commit ke branch fitur, dan membuka PR; tidak ada secret di repo.

> **Catatan jadwal:** pengerjaan efektif baru dimulai 3 Des 2026, sehingga **jadwal pemadatan PRD 16.2** yang berlaku (bukan 16.1). Target realistis: F0–F2 selesai 3–4 Des, fitur Must 5–7 Des, deploy + uji 8–9 Des, kumpul 10 Des. Item Could (F17) ditunda.

---

## F1 — Bootstrap Laravel, Breeze, Bootstrap 5, dan Design Token

**Tujuan:** kerangka aplikasi berjalan lokal (Docker) dengan login Breeze dan tampilan Bootstrap 5 sesuai `design.md`.

### 1.1 Laravel & dependensi
- [x] `composer create-project "laravel/laravel:^12.0" src` — Laravel 12.x, PHP 8.4 di image Docker.
- [x] Install `laravel/breeze` (Blade stack); **registrasi publik dinonaktifkan** (BR-13, A-01). Route tersisa hanya login + logout; register/reset password/profil dihapus.
- [x] `laravel/pint`, `phpunit`, dan `fakerphp/faker` siap.
- [x] `composer.lock` ter-commit; `pdo_pgsql` dipasang sebagai ekstensi PHP di Dockerfile (bukan Composer).
- [x] Zona waktu `Asia/Jakarta` (`APP_TIMEZONE` + `config/app.php`) dan locale `id` (NFR-10).

### 1.2 Konfigurasi database
- [x] `.env.example` (root & `src/`): `DB_CONNECTION=pgsql`, `DB_HOST=db`, `DB_PORT=5432`, kredensial dari env.
- [x] Migrasi bawaan Laravel berhasil ke PostgreSQL 16 (`users`, `cache`, `jobs`).

### 1.3 Design token & aset (design.md §2–3)
- [x] `public/css/app.css` berisi token `:root`/`[data-bs-theme="light"]` dan `[data-bs-theme="dark"]` sesuai design.md §2.3.
- [x] Utilitas `.tabular-nums`, `.amount-income`, `.amount-expense`, `--app-surface-card`, `--app-surface-subtle`, `--app-shadow-sm`.
- [x] Font Plus Jakarta Sans + JetBrains Mono via Google Fonts (`preconnect` + fallback sistem).
- [x] Bootstrap 5.3.3, Bootstrap Icons 1.11.3, Chart.js 4.4.1 — CDN versi dipin (A-05).
- [x] Komponen `<x-monogram>` (36 px navbar, 52 px login) dengan gradien `--bs-primary` → `#b85214`.
- [x] `public/js/app-theme.js`: `localStorage.theme`, mode `light|dark|auto`, listener `matchMedia`, event `themeChanged`.
- [x] Skrip anti-FOUC inline di `<head>` sebelum CSS dimuat (`layouts/partials/head.blade.php`).
- [x] Sisa Tailwind/Vite Breeze dihapus: `package.json`, `vite.config.js`, `postcss.config.js`, `tailwind.config.js`, `resources/css`, `resources/js` (mitigasi R-07).

### 1.4 Docker lokal
- [x] `Dockerfile` PHP-FPM + `pdo_pgsql`, `pgsql`, `pdo_sqlite`, `zip`, `intl`, `bcmath`.
- [x] `compose.yaml`: service `app`, `web` (Caddy), `db` (postgres:16); `db` **tanpa** `ports:` + healthcheck.
- [x] `docker/Caddyfile` untuk lokal (`:80`), siap diubah ke domain pada F15.
- [x] `docker/entrypoint.sh`: buat folder storage, `chown www-data`, migrasi otomatis (`RUN_MIGRATIONS`).
- [x] `.dockerignore` (`.git`, `.env`, `vendor`, `node_modules`, storage runtime).
- [x] `docker compose up -d --build` → 3 service Up/healthy; `http://localhost/login` → 200.

**Catatan F1**
- Composer tidak tersedia di host; scaffold dijalankan lewat image `composer:2`.
- Base image memakai **PHP 8.4** (bukan 8.3) karena `composer.lock` mengunci Symfony 8 yang mensyaratkan PHP ≥ 8.4.1. PRD mensyaratkan PHP 8.3+, jadi tetap sesuai.
- Compose pengembangan memakai bind mount `./src` + volume `vendor`/`storage` agar perubahan kode langsung terlihat. Compose produksi tanpa bind mount disiapkan pada F15.
- Lingkungan test: `phpunit.xml` memakai `force="true"` dan `tests/TestCase.php` menyinkronkan `$_ENV` → `$_SERVER` agar env Docker tidak menimpa konfigurasi test.
- Verifikasi: `php artisan test` **7 lulus (13 assertions)**; `pint --test` **35 file bersih**.

**DoD F1:** `docker compose up -d` menampilkan halaman login Breeze ber-Bootstrap 5, tema terang/gelap/sistem berfungsi tanpa flicker, dan `php artisan migrate` sukses ke PostgreSQL. — **Terpenuhi.**

---

## F2 — Skema Database, Model, Relasi, dan Seeder

**Tujuan:** seluruh struktur data PRD 10.1 terbentuk dengan constraint yang benar.

### 2.1 Migration (urutan penting)
- [x] `roles` — `name` UNIQUE (`bendahara`, `ketua_pengawas`), `display_name`.
- [x] `users` — tambah `role_id` FK → `roles.id` ON DELETE RESTRICT; unique email.
- [x] `categories` — `name`, `type` CHECK (`pemasukan`,`pengeluaran`), `is_active` default true, `created_by` FK; **unique index `(type, LOWER(name))`** (BR-06).
- [x] `transactions` — `category_id`, `type` CHECK, `amount DECIMAL(15,2)` + **CHECK amount > 0** (BR-01), `transaction_date`, `description`, `status` CHECK 4 nilai + default `draft`, `rejection_reason`, `created_by`, `verified_by`, `verified_at`, `deleted_at` (soft delete).
- [x] `transaction_attachments` — `original_name` (≤150), `stored_name` UNIQUE (UUID+ext), `mime_type`, `size_bytes` CHECK `>0 AND <=2097152`, `uploaded_by`.
- [x] `transaction_audit_logs` — hanya-tambah (tanpa `updated_at`), `action` CHECK (`updated`,`deleted`,`submitted`,`verified`,`rejected`), `old_values`/`new_values` JSONB, `reason`.
- [x] Indeks sesuai PRD 10.3: `(status, transaction_date)`, `(type, transaction_date)`, `(category_id)`, partial `(transaction_date) WHERE status='terverifikasi' AND deleted_at IS NULL`, `(created_by)`, `(transaction_id)` pada attachments & audit.
- [x] Uji `migrate:fresh` berulang tanpa error; `migrate:rollback` bersih.

### 2.2 Model Eloquent
- [x] `Role`, `User` (relasi `role()`, `categories()`, `transactions()`).
- [x] `Category` (`transactions()`, scope `active()`, cast `is_active` boolean).
- [x] `Transaction` (relasi `category()`, `creator()`, `verifier()`, `attachments()`, `auditLogs()`; `SoftDeletes`; cast `amount` decimal, `transaction_date` date).
- [x] `TransactionAttachment`, `TransactionAuditLog` (`$timestamps = false` untuk audit + isi `created_at` manual).
- [x] Scope bantu: `verified()`, `notDeleted()`, `byPeriod($start,$end)`, `pending()`.

### 2.3 Seeder & factory
- [x] `RoleSeeder` (2 role), `UserSeeder` (2 akun fiktif, password dari `.env` untuk produksi).
- [x] `CategorySeeder`: Iuran Anggota, Sponsor (pemasukan), Konsumsi Acara, Cetak Spanduk (pengeluaran).
- [x] `TransactionSeeder` sesuai PRD 10.4 → **saldo harus Rp 1.250.000** (TC-15).
- [ ] `DemoSeeder` opsional: 1.000 transaksi dummy untuk uji performa (NFR-01, TC-N01).
- [x] Factory `Transaction`/`Category` untuk feature test.
- [x] Pastikan semua data fiktif, tidak ada data pribadi nyata (NFR-S07).

### 2.4 Artefak database di akar
- [x] `database/erd.md` (Mermaid dari PRD 10.2).
- [x] `database/schema.sql` (dump skema) dan `database/contoh-query.sql` (query saldo, laporan, filter).

**DoD F2:** `php artisan migrate:fresh --seed` menghasilkan 6 tabel + data uji dengan saldo Rp 1.250.000; ERD dan dump tersedia. — **Terpenuhi.**

**Catatan F2**
- Migrasi PostgreSQL memakai `CHECK` constraint, indeks ekspresi `(type, LOWER(name))`, indeks parsial, dan `JSONB`; constraint/index khusus PostgreSQL dilewati saat test memakai SQLite.
- Seeder deterministik: 2 role, 2 akun (`bendahara@yakusa.test`, `ketua@yakusa.test`, password dari `config/seed.php`/env), 6 kategori (3 pemasukan, 3 pengeluaran), 7 transaksi, 2 lampiran. Saldo terverifikasi **Rp 1.250.000,00**.
- Verifikasi manual PostgreSQL: count `roles=2, users=2, categories=6, transactions=7, attachments=2`; saldo `1250000.00`; insert amount `0`, status invalid, ukuran lampiran >2 MB, dan kategori duplikat beda kapital semuanya ditolak constraint.
- `migrate:fresh --seed` dan `migrate:rollback` berjalan bersih.
- `php artisan test` **11 lulus (24 assertions)**; `pint --test` **55 file bersih**.

---

## F3 — Autentikasi, Role, dan Otorisasi

**Tujuan:** dua role bekerja dan setiap route terlindungi di server.

- [x] Middleware `EnsureRole` (`role:bendahara`, `role:ketua_pengawas`), terdaftar di `bootstrap/app.php`.
- [x] Alias middleware + grup route `auth`.
- [x] Policy `CategoryPolicy` dan `TransactionPolicy` (view/create/update/delete/submit/verify/reject/upload).
- [x] Aturan otorisasi sesuai matriks 5.3:
  - [x] Ketua tidak boleh CRUD kategori/transaksi/bukti (403).
  - [x] Bendahara tidak boleh verifikasi/tolak/lihat audit (403).
  - [x] Bendahara hanya boleh ubah/hapus draft & ditolak; transaksi `menunggu_verifikasi` terkunci (BR-12).
- [x] Login: pesan gagal umum "Email atau password salah" (AC-08.2), throttle Breeze aktif (AC-08.5).
- [x] Logout via POST + CSRF; tombol Back browser tidak membuka halaman internal (AC-08.4).
- [x] Guest diarahkan ke login untuk semua halaman internal & `/attachments/{id}` (AC-08.3, AC-04.4).
- [x] Sembunyikan menu yang tidak berhak di navbar **dan** tetap jaga di server.

**DoD F3:** TC-S01, TC-S02, TC-S03 lulus manual; tidak ada route internal tanpa `auth`/`role`. — **Terpenuhi** untuk route yang sudah ada; TC-S01/TC-S02/TC-S03 diverifikasi lewat feature test karena route modul baru muncul pada F5–F8.

**Catatan F3**
- `EnsureRole` menerima banyak role (`role:bendahara`), mengarahkan guest ke login, dan mengembalikan **403** untuk role yang salah.
- Alias `role` terdaftar di `bootstrap/app.php`; route internal dikelompokkan `auth`, lalu subgroup `role:bendahara` dan `role:ketua_pengawas` untuk modul berikutnya.
- `CategoryPolicy` dan `TransactionPolicy` menegakkan matriks 5.3, termasuk kunci transaksi `menunggu_verifikasi` (BR-12), syarat bukti saat submit (BR-09), dan audit hanya Ketua.
- `PreventBackHistory` menambahkan `Cache-Control: no-store` pada seluruh respons web (AC-08.4).
- Login memakai locale `id`, pesan gagal umum, dan percobaan ke-6 menghasilkan **HTTP 429** (TC-S11).
- Navbar hanya menampilkan menu sesuai role; server tetap memeriksa izin.
- `php artisan test` **23 lulus (77 assertions)**; `pint --test` **61 file bersih**.


---

## F4 — Layout Aplikasi & Komponen UI

**Tujuan:** satu layout Blade konsisten yang dipakai semua halaman.

- [x] `resources/views/layouts/app.blade.php`: navbar `navbar-expand-lg`, `container-xxl`, `<main>`.
- [x] Navbar: monogram + "YAKUSA"; menu Dashboard, Transaksi, Kategori, Laporan; Ketua melihat Verifikasi (pill badge jumlah antrean) + Jejak Audit; dropdown tema (Terang/Gelap/Ototomatis) dan dropdown profil + Logout.
- [x] Partial: `status-badge.blade.php` (4 status + ikon, design 4.3), `kpi-card.blade.php`, `empty-state.blade.php` (`bi-inbox` 2.5rem), `filter-bar.blade.php` (collapse di <768px).
- [x] Komponen tabel: `table-responsive`, nominal `text-end tabular-nums`, header `--app-surface-subtle`.
- [x] Komponen form: `input-group` awalan `Rp`, `.is-invalid`/`.invalid-feedback`, label eksplisit `for`, `role="alert"`/`aria-live`.
- [x] Modal konfirmasi alasan + **live character counter** (`0 / 10 karakter minimal`) untuk BR-05/BR-08/BR-11.
- [x] Helper format Rupiah & tanggal `dd-mm-yyyy` (NFR-10) — mis. `app/Support/Formatters.php` + Blade directive.
- [x] Layout login (PG-01) memakai monogram 52×52 dan judul "Yakin Kas Selalu Aman".

**DoD F4:** semua halaman memakai satu layout; tidak ada logika bisnis di Blade (NFR-06); badge status selalu teks+ikon. — **Terpenuhi.**

**Catatan F4**
- Layout utama memakai `navbar-expand-lg`, `container-xxl`, skip-link, `<main id="main-content">`, dan footer.
- Menu Transaksi/Kategori tampil untuk kedua role (sesuai PG-03/PG-05); Verifikasi + Jejak Audit hanya Ketua, dengan pill jumlah antrean dari `NavigationComposer` (query dipusatkan di PHP, bukan Blade).
- Komponen Blade: `x-status-badge`, `x-kpi-card`, `x-empty-state`, `x-filter-bar`, `x-table`, `x-form.amount`, `x-form.field`, `x-form.select`, `x-form.textarea`, `x-confirm-reason-modal`.
- `x-confirm-reason-modal` memakai `data-reason-modal` + `app-ui.js`: penghitung karakter langsung, submit nonaktif sampai minimal 10 karakter.
- `Formatters` menyediakan Rupiah, `dd-mm-yyyy`, dan `dd-mm-yyyy HH:mm`; tersedia sebagai `@rupiah`, `@tanggal`, dan `@tanggal_waktu`.
- Halaman login dan error 429 memakai `x-guest-layout` dengan monogram 52×52.
- `php artisan test` **40 lulus (148 assertions)**; `pint --test` **66 file bersih**.

---

## F5 — Modul Kategori (FR-01)

- [x] `CategoryController` (index, create, store, edit, update, destroy, toggle).
- [x] Form Request `StoreCategoryRequest` / `UpdateCategoryRequest`: nama wajib, ≤100, unik per `type` case-insensitive (BR-06).
- [x] Route EP-04…EP-08 dengan middleware role.
- [x] View: daftar (tabel + tombol tambah/ubah/hapus/nonaktifkan), form tambah/ubah (PG-03, PG-04).
- [x] Hapus ditolak bila kategori dipakai transaksi **termasuk yang soft-deleted**; tawarkan nonaktifkan (AC-01.3).
- [x] Jenis kategori tidak boleh diubah bila sudah dipakai (BR-06).
- [x] Kategori nonaktif tidak muncul di form transaksi baru, tetap tampil di data lama.
- [x] Flash message sukses/gagal berbahasa Indonesia (NFR-04).
- [x] Feature test: TC-01, TC-02, TC-03.

**DoD F5:** AC-01.1…AC-01.4 lulus; TC-01–03 hijau. — **Terpenuhi.**

**Catatan F5**
- Route `categories.index` untuk kedua role; create/store/edit/update/destroy/toggle memakai `role:bendahara` + Policy.
- Validasi nama unik per jenis memakai query `LOWER(name)` sehingga konsisten di SQLite (test) dan PostgreSQL (indeks ekspresi).
- Hapus kategori menghitung transaksi dengan `withTrashed()`; bila terpakai, aksi ditolak dan UI menyediakan tombol Nonaktifkan/Aktifkan.
- Edit kategori yang sudah dipakai mengunci jenis: select diganti badge + hidden input, dan server tetap menolak perubahan jenis lewat `UpdateCategoryRequest`.
- Scope `Category::active()` tersedia untuk form transaksi baru pada F6; kategori nonaktif tetap tampil di daftar.
- Paginasi memakai tampilan Bootstrap 5 (`Paginator::useBootstrapFive`).
- `php artisan test` **57 lulus (216 assertions)**; `pint --test` **70 file bersih**.

---

## F6 — Modul Transaksi (FR-02, FR-03, FR-09 dasar)

### 6.1 Form & penyimpanan
- [x] `TransactionController` (index, create, store, show, edit, update, destroy, submit).
- [x] `StoreTransactionRequest`: `amount > 0` (BR-01), kategori harus sesuai jenis (BR-02), `transaction_date <= today` (BR-10), description wajib ≤255.
- [x] `UpdateTransactionRequest`: menyalin aturan store + mengunci `type`, alasan wajib untuk `terverifikasi` (BR-05).
- [x] `DeleteTransactionRequest`: alasan wajib untuk `terverifikasi` (BR-11).
- [x] Transaksi baru selalu `draft` dan **tidak** memengaruhi saldo (AC-02.1).
- [x] Form PG-06: tanggal, kategori terfilter per jenis, nominal `Rp`, keterangan; tampilkan error di kolom yang salah.
- [x] Halaman detail PG-07: data, status, bukti, riwayat (hanya Ketua), aksi sesuai role.

### 6.2 Alur status (BR-03, BR-05, BR-11, BR-12)
- [x] `submit`: hanya dari `draft`/`ditolak`, wajib ≥1 bukti (BR-09), status → `menunggu_verifikasi`.
- [x] Edit `draft`/`ditolak`: bebas, status kembali `draft`.
- [x] Edit `terverifikasi`: **alasan wajib ≥10 karakter**, catat old/new + alasan, status → `menunggu_verifikasi`, keluar dari saldo (BR-05).
- [x] Edit `menunggu_verifikasi`: ditolak 403 (BR-12).
- [x] Hapus: soft delete; `terverifikasi` wajib alasan + audit (BR-11); `menunggu_verifikasi` ditolak.
- [x] Guard transisi status terpusat di `TransactionService` — tolak transisi tidak valid (AC-05.5).

### 6.3 Daftar, cari, filter
- [x] Filter: rentang tanggal (inklusif), kategori, status, jenis; pencarian keterangan (FR-09).
- [x] Paginasi 15 baris + `withQueryString()` agar filter bertahan (AC-09.4).
- [x] Eager loading `with(['category','creator','verifier'])` — hindari N+1 (NFR-02).
- [x] Empty state "Data tidak ditemukan" / "Belum ada transaksi pada periode ini" (AC-09.3, AC-07.3).
- [x] Input `' OR 1=1 --` diperlakukan sebagai teks (AC-09.5) — pakai Eloquent/parameterized.
- [x] Feature test: TC-04…TC-07, TC-20, TC-23.

**DoD F6:** AC-02.*, AC-03.*, AC-09.*, BR-03/05/10/11/12 lulus; TC-04–07, TC-20, TC-23 hijau. — **Terpenuhi.**

**Catatan F6**
- `TransactionService` sebagai single source of truth untuk transisi status dan audit log.
- `StoreTransactionRequest` memvalidasi: nominal > 0 (BR-01), kategori aktif & jenis sesuai (BR-02), tanggal ≤ hari ini (BR-10), deskripsi ≤ 255.
- `UpdateTransactionRequest` mengunci `type` (Rule::in([$type])); alasan wajib bila status `terverifikasi`.
- `DeleteTransactionRequest` mengharuskan alasan untuk transaksi terverifikasi.
- `submit` memerlukan minimal 1 bukti (BR-09); `pending` terkunci untuk edit/hapus (BR-12).
- Edit terverifikasi → kembali `menunggu_verifikasi`, `verified_by/verified_at` dibersihkan, saldo dikurangi, audit log berisi nilai lama/baru + alasan.
- Filter daftar: pencarian keterangan (`q`), jenis, status, kategori, rentang tanggal inklusif; eager loading + `withCount('attachments')`.
- Komponen `filter-bar` diperbarui support `<form action>`.
- Komponen `x-form.field` dan `x-form.textarea` dikembangkan untuk `min/max` dan `minlength/maxlength`.
- `app-ui.js` mendukung `data-reason-form` selain `data-reason-modal` untuk live counter di form edit.
- `TransactionAuditLog::changes()` menghasilkan ringkasan perubahan yang rapi untuk halaman detail.
- `php artisan test` **90 lulus (394 assertions)**; `pint --test` **76 file bersih**.

---

## F7 — Bukti Transaksi (FR-04, BR-07)

- [x] `AttachmentController` (store, show, destroy) + `UploadAttachmentRequest`.
- [x] Validasi server: ekstensi **dan** MIME (`jpg/jpeg`, `png`, `pdf`), maks 2 MB, maks 3 berkas/transaksi, tolak SVG/`.exe`/`.php`, tolak ekstensi ganda (`x.php.jpg`), tolak berkas kosong (8.5, BR-07).
- [x] Simpan ke disk privat `storage/app/private/attachments/{transaction_id}` dengan nama **UUID + ekstensi asli**; `original_name` dibersihkan & ≤150 karakter.
- [x] Simpan metadata `mime_type`, `size_bytes`, `uploaded_by`.
- [x] Route `GET /attachments/{id}` berotorisasi (B & K), `Storage::download()`; tidak ada URL publik langsung (AC-04.4, TC-S10).
- [x] Upload/ganti/hapus hanya Bendahara dan hanya saat `draft`/`ditolak` (kecuali alur edit).
- [x] UI dropzone (design 4.5): border dashed, info format/ukuran/jumlah, daftar lampiran.
- [x] Pratinjau langsung PG-07/PG-08: gambar inline + modal lightbox; PDF via `<iframe>` + tombol "Buka di Tab Baru"; tab thumbnail untuk multi-lampiran.
- [x] Feature test: TC-08, TC-09, TC-10.

**DoD F7:** AC-04.1…AC-04.5 lulus; berkas hanya bisa diakses lewat route berotorisasi; TC-08–10 hijau. — **Terpenuhi.**

**Catatan F7**
- Disk `private` ditambahkan di `config/filesystems.php` (root `storage/app/private`, `serve => false`) agar berkas tidak pernah disajikan langsung oleh web server.
- `AttachmentController@store` menyimpan dengan `storeAs()` nama `Str::uuid()` + ekstensi asli, lalu metadata dicatat dalam transaksi DB; `destroy` menghapus baris + berkas fisik.
- `UploadAttachmentRequest` memeriksa `isValid()`, ekstensi **dan** MIME hasil `getMimeType()` (bukan MIME klien), ekstensi ganda berbahaya, batas 2 MB, dan kuota 3 berkas.
- `original_name` dinormalisasi: `basename`, hanya huruf/angka/spasi/`.`/`-`/`_`, dipotong ≤150 karakter.
- Halaman detail transaksi dirombak jadi dua kolom: detail + audit di kiri, pratinjau/dropzone di kanan; tab Bootstrap untuk multi-lampiran; PDF memakai `<iframe>` dengan fallback tombol buka/unduh.
- Respons unduhan memakai `Content-Disposition: inline` untuk JPG/PNG/PDF agar bisa dipratinjau, tetap melalui route berotorisasi.
- Smoke test live via Caddy: unggah PDF, pratinjau iframe, unduh inline, tolak `.exe` dan berkas >2 MB, hapus lampiran — semua sesuai.
- `php artisan test` **111 lulus (484 assertions)**; `pint --test` **79 file bersih**.

---

## F8 — Verifikasi & State Machine (FR-05, BR-03/08/09)

- [x] `VerificationController` (index, verify, reject) — khusus Ketua.
- [x] Halaman antrean PG-08: tabel transaksi `menunggu_verifikasi`, badge jumlah di navbar.
- [x] Setujui: status → `terverifikasi`, isi `verified_by` + `verified_at` (AC-05.1), catat audit `verified`.
- [x] Tolak: alasan wajib **≥10 karakter** (BR-08), simpan `rejection_reason`, status → `ditolak`, audit `rejected`.
- [x] Tolak verifikasi transaksi `draft` via request langsung (AC-05.5).
- [x] Cegah double-submit/race: transisi kedua gagal karena status sudah berubah (AC-05.5 alur alternatif) — gunakan transaksi DB + cek status.
- [x] UI: panel detail 2 kolom (rincian+aksi kiri, pratinjau bukti kanan) di desktop; menumpuk di mobile.
- [x] Bendahara melihat alasan penolakan di detail & bisa memperbaiki lalu ajukan ulang.
- [x] Feature test: TC-11, TC-12, TC-13, TC-14.

**DoD F8:** AC-05.1…AC-05.6 lulus; semua transisi hanya lewat tabel 8.2; TC-11–14 hijau. — **Terpenuhi.**

**Catatan F8**
- Route `verifications.index` (GET `/verifikasi`), `verifications.approve` (POST `/verifikasi/{id}/setujui`), `verifications.reject` (POST `/verifikasi/{id}/tolak`) berada dalam middleware `role:ketua_pengawas`; Bendahara mendapat HTTP 403 (AC-05.4).
- `TransactionService@verify` dan `@reject` membuka transaksi DB, mengambil ulang baris dengan `lockForUpdate()`, lalu memeriksa status masih `menunggu_verifikasi`; permintaan kedua gagal dengan pesan transisi tidak valid (BR-03, AC-05.5).
- `verify()` mengisi `verified_by`/`verified_at` dan membersihkan `rejection_reason`; `reject()` menyimpan alasan ter-`trim`, mengosongkan `verified_by`/`verified_at`, dan mencatat audit `rejected`.
- `RejectTransactionRequest` memvalidasi `reason` wajib, 10–1000 karakter dengan pesan Bahasa Indonesia; service memvalidasi ulang sebagai lapisan kedua.
- Policy mendapat `verifyAny` (hanya Ketua) untuk halaman antrean; aksi tetap memakai `verify`/`reject` yang mensyaratkan status pending.
- Halaman detail transaksi menampilkan kartu **Keputusan Verifikasi** (Setujui/Tolak) untuk Ketua saat pending, modal alasan penolakan dengan penghitung karakter, serta memulihkan kartu **Aksi** Bendahara (Ubah, Ajukan Verifikasi, Hapus) yang sempat hilang saat perombakan layout F7.
- Smoke test live via Caddy: buat draft + unggah bukti + ajukan, setujui sebagai Ketua, tolak tanpa/6 karakter/valid, cek alasan tampil di sisi Bendahara, dan approve draft langsung → 403 — semua sesuai.
- `php artisan test` **126 lulus (552 assertions)**; `pint --test` **82 file bersih**.

---

## F9 — Saldo Otomatis & Dashboard (FR-06, BR-04)

- [x] `BalanceService`: `balance()` = Σ pemasukan terverifikasi − Σ pengeluaran terverifikasi, hanya `deleted_at IS NULL` (BR-04); tanpa kolom saldo tersimpan (AC-06 alur normal).
- [x] Metode pendukung: `incomeThisMonth()`, `expenseThisMonth()`, `pendingCount()`, `needsActionCount()`.
- [x] Dashboard PG-02 sesuai role:
  - [x] Bendahara: saldo, pemasukan/pengeluaran bulan ini, jumlah draft+ditolak yang perlu ditindaklanjuti.
  - [x] Ketua: saldo, pemasukan/pengeluaran, jumlah menunggu verifikasi + tombol "Periksa Sekarang".
- [x] KPI card 4 kolom (`col-12 col-sm-6 col-xl-3`), aksen `border-start border-4`, nominal `tabular-nums`.
- [x] Saldo negatif: kartu berubah alert merah lembut + ikon + teks "Saldo kas saat ini negatif" (A-03).
- [x] 5 transaksi terbaru di dashboard.
- [x] Pastikan edit transaksi terverifikasi langsung mengeluarkannya dari saldo (AC-06.3); soft delete juga (AC-06.4).
- [x] Feature test: TC-15, TC-16 (dan cek TC-17/18 saldo).

**DoD F9:** AC-06.1…AC-06.4 lulus; saldo dashboard = Rp 1.250.000 pada seed PRD; TC-15/16 hijau. — **Terpenuhi.**

**Catatan F9**
- `DashboardController` merangkum angka lewat `BalanceService`; tidak ada perhitungan bisnis di Blade (NFR-06).
- `BalanceService@incomeThisMonth`/`@expenseThisMonth` memakai `transaction_date` bulan berjalan dan hanya status `terverifikasi`.
- Ditemukan dan diperbaiki bug perbandingan tanggal: `Transaction::scopeByPeriod` kini memakai `whereDate` (bukan `whereBetween` string) sehingga transaksi pada hari terakhir periode tetap terhitung di SQLite maupun PostgreSQL.
- Kartu antrean dinamis: Bendahara melihat `needsActionCount()` (draft + ditolak) dengan tautan "Tindak Lanjuti"; Ketua melihat `pendingCount()` dengan tautan "Periksa Sekarang".
- Saldo negatif memakai state `negative` pada `x-kpi-card` (kelas `kpi-card--negative`, ikon peringatan, teks aksesibel).
- Tabel "Transaksi Terbaru" menampilkan 5 baris terurut `transaction_date` lalu `id` menurun, dengan tautan ke detail dan badge status.
- Smoke test live via Caddy: dashboard Bendahara dan Ketua menampilkan saldo **Rp 1.250.000**, KPI bulanan, transaksi terbaru, serta pintasan antrean sesuai role.
- `php artisan test` **135 lulus (584 assertions)**; `pint --test` **85 file bersih**.

---

## F10 — Laporan & Grafik (FR-07)

- [x] `ReportController@index`: validasi periode (awal ≤ akhir, AC-07.4), default bulan berjalan.
- [x] Ringkasan: total pemasukan, total pengeluaran, saldo akhir periode — hanya transaksi terverifikasi (AC-07.2).
- [x] Tabel rincian transaksi terverifikasi + paginasi.
- [x] Data grafik dikirim via `@json` (tanpa API terpisah, PRD 12).
- [x] Grafik batang pemasukan vs pengeluaran per bulan (warna `#2E7D5B`/`#C84B4B`, dark `#4CAF82`/`#E56B6B`, `borderRadius: 6`).
- [x] Grafik donat komposisi pengeluaran per kategori (palet hangat design 4.6).
- [x] `responsive: true` + `maintainAspectRatio: false` dalam wadah tinggi tetap (AC-10.4).
- [x] Listener `themeChanged` memperbarui tick/grid/legend chart (design 4.6).
- [x] Empty state "Belum ada data pada periode ini" tanpa error (AC-07.3).
- [x] Layout: batang `col-lg-8`, donat `col-lg-4` di desktop; menumpuk di tablet/mobile.
- [x] Feature test: TC-21, TC-22.

**DoD F10:** AC-07.1…AC-07.4 lulus; total laporan = hitung manual; TC-21/22 hijau. — **Terpenuhi.**

**Catatan F10**
- `ReportController@index` memvalidasi `date_from`/`date_to` (`after_or_equal`) dan default ke awal/akhir bulan berjalan; semua angka dihitung dari query `verified()->byPeriod(...)`, tidak ada logika bisnis di Blade (NFR-06).
- Ringkasan laporan (pemasukan, pengeluaran, saldo akhir) dan tabel rincian memakai transaksi `terverifikasi` pada periode saja; draft, menunggu, dan ditolak tidak dihitung (AC-07.2).
- Grafik batang menampilkan maksimum 12 bulan terakhir dari periode agar tetap terbaca; grafik donat mengelompokkan pengeluaran per kategori dan diurutkan menurun.
- Data grafik dikirim sebagai `@json` di `@push('scripts')` (tanpa endpoint API), dengan `responsive: true`, `maintainAspectRatio: false`, dan wadah `.chart-frame` setinggi `320px` (AC-10.4).
- Listener `themeChanged` menyesuaikan warna tick/grid/legend serta warna batang terang/gelap (`#2E7D5B`/`#C84B4B` → `#4CAF82`/`#E56B6B`).
- Ditemukan dan diperbaiki bug Blade: `@push('scripts')` yang diletakkan setelah `</x-app-layout>` tidak pernah dirender; blok dipindah ke dalam slot layout. Litbang ini juga memastikan Chart.js termuat dari CDN yang sudah ada.
- Smoke test live via Caddy: default bulan berjalan menampilkan empty state, periode 1–31 Oktober 2026 menampilkan pemasukan **Rp 2.500.000**, pengeluaran **Rp 1.250.000**, saldo akhir **Rp 1.250.000**, dua kanvas grafik, dan rincian hanya transaksi terverifikasi; rentang terbalik ditolak validasi.
- `php artisan test` **144 lulus (637 assertions)**; `pint --test` **87 file bersih**.

---

## F11 — Audit Trail (FR-11)

- [x] `TransactionObserver` pada `Transaction` (updated, deleted, restored bila ada).
- [x] Catat audit saat: submit, verify, reject, edit transaksi terverifikasi, soft delete transaksi terverifikasi (8.2).
- [x] `old_values`/`new_values` JSONB berisi field yang berubah; `reason` dari atribut sementara model (mis. `$transaction->audit_reason`) — bukan dari Observer langsung.
- [x] Alasan wajib sebelum simpan untuk edit/hapus terverifikasi (AC-11.2) — validasi di Form Request, bukan hanya UI.
- [x] `AuditLogController@index` (khusus Ketua) + filter transaksi/aksi/pengguna/tanggal.
- [x] Halaman PG-10: tabel log, ID/JSON pakai JetBrains Mono, detail old→new.
- [x] Tidak ada route ubah/hapus log; tidak ada tombol di UI (AC-11.4, TC-S14).
- [x] Bendahara akses `/audit-logs` → 403 (AC-11.3).
- [x] Feature test: TC-17, TC-18, TC-19.

**DoD F11:** AC-11.1…AC-11.4 lulus; setiap perubahan transaksi terverifikasi punya jejak lengkap; TC-17–19 hijau. — **Terpenuhi.**

**Catatan F11**
- `App\Observers\TransactionObserver` didaftarkan di `AppServiceProvider@boot`; ia menulis `transaction_audit_logs` pada event `updated` dan `deleted`.
- Pelaku dan alasan tidak dibaca dari request di dalam Observer. `TransactionService` memanggil `$transaction->withAudit($user, $reason)` sehingga Observer hanya menulis log ketika konteks audit memang diset — seeder/import tidak mengotori jejak.
- Aksi ditentukan dari transisi status: `draft/ditolak → menunggu` = `submitted`, `menunggu → terverifikasi` = `verified`, `menunggu → ditolak` = `rejected`, `terverifikasi → menunggu` = `updated`, dan soft delete terverifikasi = `deleted`.
- `old_values` diambil dari snapshot `originalAuditSnapshot()` pada event `updating`, sedangkan `new_values` dari `auditSnapshot()` setelah perubahan — lengkap dengan `amount`, `transaction_date`, `description`, `status`, kategori, dan jenis.
- Validasi alasan ≥10 karakter untuk edit/hapus transaksi terverifikasi tetap di `UpdateTransactionRequest`/`DeleteTransactionRequest` (lapisan service juga memeriksa), jadi request langsung tanpa alasan ditolak sebelum tersimpan (TC-17).
- `AuditLogController@index` khusus Ketua (policy `TransactionAuditLogPolicy@viewAny`) dengan filter kata kunci keterangan, aksi, pelaku, ID transaksi, dan rentang tanggal; data transaksi yang sudah soft delete tetap ditampilkan lewat `withTrashed()`.
- Halaman `/audit-logs` menampilkan tabel log, badge aksi, ringkasan perubahan, alasan, serta panel JSON nilai lama/baru dalam font JetBrains Mono. Tidak ada route/tombol ubah atau hapus log (AC-11.4).
- Ditemukan dan diperbaiki bug Blade yang sama seperti F10: blok `@push('scripts')` di `transactions/show.blade.php` berada setelah `</x-app-layout>` sehingga skrip dropzone/pratinjau tidak pernah dirender; blok dipindah ke dalam slot layout.
- Smoke test live via Caddy: Bendahara mendapat 403 pada `/audit-logs`; Ketua melihat empty state lalu log `submitted`, `verified`, `updated` (Rp 150.000 → Rp 160.000 + alasan), dan `deleted` (soft delete + alasan), serta filter aksi/kata kunci berfungsi.
- `php artisan test` **156 lulus (713 assertions)**; `pint --test` **91 file bersih**.

---

## F12 — Pencarian & Filter Final (FR-09)

- [x] Pastikan filter bar lengkap: tanggal awal/akhir, kategori, status, jenis, kata kunci.
- [x] Validasi tanggal filter (awal ≤ akhir) dengan pesan jelas.
- [x] Filter bertahan saat paginasi & saat berpindah status (query string).
- [x] Tombol "Reset filter".
- [x] Uji dengan 100+ transaksi dummy: hasil tepat, ≤15 query per halaman (NFR-02).
- [x] Feature test TC-23 lengkap (kombinasi semua filter).

**DoD F12:** AC-09.1…AC-09.5 lulus; TC-23 hijau. — **Terpenuhi.**

**Catatan F12**
- Filter di `TransactionController@index` mencakup kata kunci keterangan, jenis, status, kategori, tanggal awal, dan tanggal akhir; semua kombinasi memakai query Eloquent berparameter sehingga aman dari injeksi (AC-09.5).
- Validasi rentang tanggal memakai `after_or_equal` dengan pesan Bahasa Indonesia. `x-filter-bar` kini menampilkan alert error di atas form agar pesan tetap terlihat meskipun panel filter sedang diciutkan di mobile.
- Paginasi memakai `withQueryString()`; tautan halaman membawa seluruh filter. Tombol **Reset** mengarah ke daftar tanpa query string.
- Empty state membedakan "Data tidak ditemukan" (filter aktif) dari "Belum ada transaksi pada periode ini" (tanpa filter) — AC-09.3.
- Uji beban: 120 transaksi dummy + kombinasi filter tetap di bawah 15 query per halaman (NFR-02); 90 hasil terverifikasi dihitung tepat.
- Smoke test live via Caddy: kombinasi jenis=pengeluaran, status=terverifikasi, dan rentang 1–15 Oktober 2026 hanya menampilkan 2 transaksi yang cocok; nilai filter bertahan di form; pencarian tanpa hasil dan input `' OR 1=1 --` diperlakukan sebagai teks biasa; rentang tanggal terbalik menampilkan pesan validasi.
- `php artisan test` **163 lulus (762 assertions)**; `pint --test` **92 file bersih**.

---

## F13 — Responsif, Dark Mode, Aksesibilitas

- [x] Uji 360 px: tanpa scroll horizontal, navbar hamburger berfungsi, KPI 1 kolom, filter terlipat, tabel `table-responsive` (AC-10.1, AC-10.2).
- [x] Uji 768 px: KPI 2×2, grafik menumpuk, form/antrean lebar penuh (AC-10.3).
- [x] Uji ≥1200 px: `container-xxl`, KPI 4 kolom, grafik berdampingan, detail/verifikasi 2 kolom.
- [x] Semua halaman dicek di mode terang **dan** gelap; tidak ada teks tak terbaca.
- [x] Toggle tema: Terang/Gelap/Ototomatis; pilihan tersimpan di `localStorage`; ikon berubah (`bi-sun-fill`, `bi-moon-stars-fill`, `bi-circle-half`).
- [x] Tidak ada FOUC saat reload di mode gelap.
- [x] Kontras teks ≥4.5:1; badge status selalu teks + ikon (bukan warna saja).
- [x] `:focus-visible` ring `--bs-primary` 3px/25% pada semua elemen interaktif.
- [x] Semua input punya `<label for>`; tombol ikon punya `aria-label` bahasa Indonesia.
- [x] Target sentuh ≥40–44 px dan jarak ≥8 px di mobile.
- [x] Uji di Chrome & Firefox terbaru (NFR-05).

**DoD F13:** TC-25 lulus di 3 breakpoint; tidak ada pelanggaran aksesibilitas kritis. — **Terpenuhi.**

**Catatan F13**
- Layout diuji otomatis dengan Chrome headless + Puppeteer pada **360×800**, **768×900**, dan **1280×900** untuk dashboard, transaksi, laporan, audit, dan detail transaksi: **15/15 pemeriksaan layout lulus** — tidak ada scroll horizontal di dokumen, tabel tetap `table-responsive`, KPI 1/2/4 kolom sesuai breakpoint, dua grafik menumpuk di bawah 992 px dan berdampingan di atasnya, filter terlipat lalu terbuka di mobile, serta navbar hamburger berfungsi.
- Tema diuji lewat UI: Terang → Gelap → reload (pilihan bertahan di `localStorage`) → Otomatis mengikuti `prefers-color-scheme` dan bereaksi saat preferensi OS berubah. Ikon dan `aria-pressed` ikut berubah; skrip anti-FOUC tetap berada di `<head>` sebelum stylesheet.
- Kontras mode terang dinaikkan agar teks putih pada tombol dan tautan memenuhi WCAG AA 4.5:1: `--bs-primary` menjadi `#B85214` dan `--bs-danger` menjadi `#B23C3C`, dengan token teks turunan `--app-primary-text`, `--app-success-text`, `--app-danger-text`, `--app-warning-text` untuk teks di atas latar *tint*. Mode gelap memakai teks terang di atas *tint* gelap dan teks gelap pada badge terang.
- `:focus-visible` global sebelumnya kalah spesifisitas dari `.btn:focus-visible { outline: 0 }` milik Bootstrap; aturan khusus untuk `.btn`, `.form-control`, `.form-select`, `.page-link`, `.dropdown-item`, `.navbar-toggler`, dan `.btn-close` ditambahkan sehingga cincin fokus 3 px/25% benar-benar tampil.
- Semua kontrol formulir memiliki `<label for>` (input berkas bukti diberi `aria-label`), tombol ikon memiliki nama aksesibel, dan tombol menu pengguna memakai `aria-label` yang memuat nama tampil agar lolos aturan `label-content-name-mismatch`.
- Target sentuh mobile: `.btn`, `.nav-link`, `.form-control`, `.form-select`, `.page-link`, `.dropdown-item`, dan `.navbar-toggler` minimal 44 px (`.btn-sm` 40 px), tombol tutup modal 44×44 px, dan jarak tombol aksi tabel dinaikkan menjadi `gap-2` (8 px).
- Uji aksesibilitas otomatis dengan **axe-core** (tag WCAG 2.0/2.1 A–AA): **22 pemindaian** pada 8 halaman terautentikasi + login, mode terang/gelap di 1280 px dan halaman kunci di 360 px — **0 pelanggaran**.
- `AccessibilityTest` menambahkan 5 pengujian (329 assertions): label/landmark/nama tombol di 17 halaman, urutan skrip anti-FOUC, rasio kontras token terang/gelap, cincin fokus + target sentuh + tabel responsif, dan navbar kolaps.
- `php artisan test` **168 lulus (1.091 assertions)**; `pint --test` **93 file bersih**.

---

## F14 — Pengujian Otomatis & Manual

### 14.1 Feature test wajib (NFR-07)
- [x] BR-01 nominal > 0 (TC-04, TC-07).
- [x] BR-03 transisi status valid/tidak valid (TC-12, TC-14, TC-20).
- [x] BR-04 rumus saldo & pengecualian status/soft delete (TC-15, TC-16).
- [x] BR-05 edit terverifikasi + audit + verifikasi ulang (TC-17, TC-18).
- [x] BR-06 kategori duplikat & terpakai (TC-01–03).
- [x] BR-07 validasi berkas (TC-08–10).
- [x] BR-08 alasan penolakan ≥10 karakter (TC-13).
- [x] BR-09 submit tanpa bukti (TC-11).
- [x] BR-11 hapus terverifikasi + audit (TC-19).
- [x] BR-12 transaksi menunggu terkunci (TC-20).
- [x] FR-07 laporan (TC-21, TC-22).
- [x] FR-09 filter & paginasi (TC-23).
- [x] Otorisasi 403 per route (TC-S01, TC-S02).
- [x] `php artisan test` hijau 100% — **176 lulus (1.117 assertions)**; `pint --test` **95 file bersih**.

### 14.2 Uji manual & keamanan
- [x] TC-24 login/logout/back button — otomatis + uji browser Chrome: password salah menampilkan pesan umum, login valid ke dashboard, logout ke login, tombol Back tetap di login.
- [x] TC-25 responsif 3 breakpoint — Chrome: **15/15 layout lulus**, axe **22 pemindaian / 0 pelanggaran**; Firefox: **21/21 layout lulus**, axe **8 pemindaian / 0 pelanggaran**.
- [x] TC-S01…TC-S14 — 403 per role, bcrypt `$2y$`, input invalid ditolak backend, SQL injection sebagai teks, XSS di-escape, CSRF **419**, tidak ada secret di repo, path bukti **403**, throttle **429**, seeder fiktif, audit tanpa route ubah/hapus. TC-S12 produksi (port VPS + `APP_DEBUG=false`) menunggu F15.
- [x] TC-D01, TC-D02 — `compose ps` sehat, log app bersih, `down` → `up -d` mempertahankan 7 transaksi dan 2 berkas bukti.
- [ ] TC-D03, TC-D04 — restart VPS dan HTTPS produksi dijadwalkan pada **F15** (konfigurasi `restart: unless-stopped` dan Caddy produksi sudah disiapkan).
- [x] TC-N01 performa 1.000 transaksi — `PerformanceTest`: dashboard dan daftar < 3 detik, daftar ≤ 15 query.
- [ ] TC-N02 usability 3 anggota non-pengembang — memerlukan pengguna manusia; prosedur sudah ditulis, dijadwalkan sebelum demo pada **F16**.
- [x] Isi `docs/testing.md` — ID, hasil, tanggal, penguji, perintah, dan bukti uji browser/otomatis.

**DoD F14:** semua test prioritas Must lulus (M-02 100%); `docs/testing.md` terisi; tidak ada bug blocker terbuka. — **Terpenuhi.**

**Catatan F14**
- Test baru: `SecurityTest` (XSS index/detail, CSRF 419), `PerformanceTest` (1.000 transaksi, ≤3 detik, ≤15 query), perluasan `Auth\AuthenticationTest` (hash bcrypt, registrasi publik nonaktif), dan `SeededDatabaseTest` (identitas fiktif, berkas bukti seed ada di disk privat).
- Bug ditemukan saat uji manual: bukti hasil seeder hanya berupa baris database tanpa berkas fisik sehingga pratinjau/unduh **404**. `TransactionAttachmentSeeder` sekarang menulis PDF contoh dari `database/seeders/fixtures/bukti-contoh.pdf`, memakai `updateOrCreate`, dan mengatur izin baca `0644/0755`; unduhan seed terverifikasi **200 application/pdf** dan path publik tetap **403**.
- Uji browser: TC-24 lulus di Chrome (setelah logout, tombol Back tetap di `/login`); TC-25 lulus 15/15 layout dan 0 pelanggaran axe di Chrome, serta 21/21 layout dan 0 pelanggaran axe di Firefox.
- Total akhir: **176 test / 1.117 assertions**, **95 file Pint bersih**, **0 bug blocker**.


---

## F15 — Deployment VPS + HTTPS (DEP-01…DEP-09)

- [ ] Siapkan VPS Linux + Docker + Docker Compose; buat user non-root.
- [ ] DNS domain/subdomain → IP VPS (lakukan sedini mungkin, R-05).
- [ ] `Dockerfile` produksi: `composer install --no-dev --optimize-autoloader`, `chown www-data` storage & bootstrap/cache.
- [ ] `compose.yaml` produksi: `app`, `web` (Caddy 80/443), `db` tanpa `ports`; `restart: unless-stopped`.
- [ ] Volume `pgdata`, `app_storage`, `caddy_data`; uji data tetap ada setelah `down` → `up -d` (DEP-03).
- [ ] `.env` server: `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` baru, kredensial DB kuat (DEP-05).
- [ ] `docker/Caddyfile`: domain + HTTPS otomatis + `php_fastcgi app:9000`.
- [ ] Jalankan `config:cache`, `route:cache`, `view:cache`, `migrate --force`.
- [ ] Seeder produksi hanya akun awal; ganti password default.
- [ ] Verifikasi: HTTPS valid tanpa peringatan, HTTP redirect ke HTTPS, port 5432 tertutup dari luar, log terbaca (DEP-06, DEP-08, DEP-09).
- [ ] Uji restart VPS → container hidup otomatis (DEP-04).

**DoD F15:** aplikasi online di domain dengan HTTPS valid; DEP-01…DEP-09 terpenuhi.

---

## F16 — Dokumentasi & Presentasi

- [ ] `README.md`: deskripsi, stack, prasyarat, cara jalan lokal (Docker & non-Docker), akun demo, struktur folder.
- [ ] `docs/deployment.md`: clone → `.env` → build → up → migrate → HTTPS, plus troubleshooting (izin storage, DNS, port).
- [ ] `docs/testing.md`: rencana + hasil + bukti.
- [ ] `database/erd.md` + dump skema final.
- [ ] Perbarui checklist Bab 18 (kolom Implementasi ☑).
- [ ] Setiap anggota siapkan penjelasan 3 menit bagiannya (15.1) + demo alur end-to-end.
- [ ] Latihan presentasi 9 Des; siapkan akun & data demo bersih.
- [ ] Feature freeze 7 Des — setelah itu hanya bugfix.

**DoD F16:** dokumentasi lengkap & akurat; semua anggota bisa menjelaskan bagiannya (M-06).

---

## F17 — Opsional (hanya setelah semua Must lulus)

- [x] FR-12 ekspor laporan CSV.
- [x] FR-12 ekspor PDF (`barryvdh/laravel-dompdf`).
- [x] Halaman profil & ganti password.
- [x] Mode gelap sudah termasuk F13 (bukan opsional lagi karena ada di design.md).

**DoD F17:** ekspor CSV/PDF dan pengelolaan profil berjalan untuk kedua role, tervalidasi, dan teruji. — **Terpenuhi.**

**Catatan F17**

- Route `GET /laporan/ekspor?format=csv|pdf` (EP-23) memakai filter periode yang sama dengan halaman laporan dan hanya memuat transaksi `terverifikasi`.
- CSV memakai BOM UTF-8, ringkasan periode, rincian kronologis, dan proteksi formula injection; PDF dirender `barryvdh/laravel-dompdf` dengan ringkasan, rincian, serta identitas dokumen.
- Halaman `GET /profil` menyatukan data akun dan ganti password. `ProfileUpdateRequest` memvalidasi nama/email (unik, dinormalisasi), sedangkan `PasswordUpdateRequest` mewajibkan password saat ini, konfirmasi, dan minimal 8 karakter.
- Profil dapat diakses kedua role; perubahan `role_id` atau field lain di luar nama/email diabaikan. Setelah ganti password, sesi diregenerasi dan login memakai password baru.
- `php artisan test` **196 lulus (1.220 assertions)**; `pint --test` **100 file bersih**. Rincian di `docs/testing.md` TC-26–TC-29.

---

## Matriks Keterlacakan Fitur → Fase → Uji

| FR | Fase | Test case |
| --- | --- | --- |
| FR-01 Kategori | F5 | TC-01–03 |
| FR-02 Pemasukan | F6 | TC-04–06 |
| FR-03 Pengeluaran | F6 | TC-07 |
| FR-04 Bukti | F7 | TC-08–10 |
| FR-05 Verifikasi | F8 | TC-11–14 |
| FR-06 Saldo | F9 | TC-15–16 |
| FR-07 Laporan/Grafik | F10 | TC-21–22 |
| FR-08 Login/Dashboard | F3, F4, F9 | TC-24 |
| FR-09 Cari/Filter | F6, F12 | TC-23 |
| FR-10 Responsif | F13 | TC-25 |
| FR-11 Audit | F11 | TC-17–19 |
| FR-12 Ekspor/Profil (Could) | F17 | TC-26–TC-29 |
| Keamanan NFR-S | F3, F7, F14 | TC-S01–S14 |
| Deployment DEP | F1, F15 | TC-D01–D04 |
| Performa NFR-01/02 | F6, F14 | TC-N01 |

---

## Papan Progres Mingguan

| Milestone | Tanggal | Target | Status |
| --- | --- | --- | --- |
| M1: MVP lokal | 19–25 Nov | Docker lokal, login role, kategori CRUD, transaksi draft + ajukan, seeder | `[ ]` |
| M2: Fitur lengkap | 26 Nov–2 Des | Bukti, verifikasi, saldo, audit, filter, grafik/laporan, responsif, test BR | `[ ]` |
| M3: Deploy & presentasi | 3–10 Des | VPS + HTTPS, dokumentasi, uji keamanan, latihan | `[ ]` |

**Jadwal internal M3:** 3–4 Des deploy awal + bugfix · 5–6 Des uji keamanan/hak akses/performa · 7–8 Des feature freeze + dokumentasi · 9 Des latihan demo · 10 Des pengumpulan.

> Jika mulai terlambat, pakai jadwal pemadatan PRD 16.2 dan **tunda seluruh item Could (F17)**.

---

## Log Checkpoint (isi saat rapat/akhir pekan)

| Tanggal | Fase | Selesai | Terhambat | Catatan / keputusan |
| --- | --- | --- | --- | --- |
| 2026-12-03 | F0 | Struktur repo, README, CONTRIBUTING, `.gitignore`, `.env.example`, branch `develop` | Konfirmasi Q-01…Q-09; branch protection GitHub (manual) | Mulai efektif 3 Des → pakai jadwal pemadatan 16.2. Default PRD dipakai sampai ada keputusan dosen. |
| 2026-12-10 | F17 | Ekspor laporan CSV/PDF, halaman profil, ganti password | — | Fitur Could dikerjakan setelah seluruh Must lulus (F14). F15 (deploy) dan F16 (dokumentasi/presentasi) tetap terbuka. |
| 2026-12-10 | — | Rebranding aplikasi menjadi **YAKUSA** (Yakin Kas Selalu Aman) | — | Nama aplikasi, monogram (H→Y), navbar, judul halaman, PDF/CSV, email seeder, dan nama database (`yakusa`) diperbarui. HIMATIF tetap dipakai sebagai organisasi contoh pada studi kasus. |
| 2026-12-10 | — | Kategori **Lainnya** untuk pemasukan dan pengeluaran | — | Ditambahkan di `CategorySeeder` agar tersedia di form Tambah Pemasukan dan Tambah Pengeluaran; kategori unik per jenis sesuai BR-06. |
| | | | | |

---

## Catatan Keputusan (dari Q-01…Q-09)

| ID | Pertanyaan | Keputusan | Tanggal |
| --- | --- | --- | --- |
| Q-01 | Struktur folder `src/` + `database/` atau Laravel di akar? | | |
| Q-02 | VPS/domain dari kampus atau beli sendiri? | | |
| Q-03 | Ekspor PDF/CSV diharapkan? | | |
| Q-04 | Boleh lebih dari satu akun per role? | | |
| Q-05 | Verifikasi ulang setelah edit dapat diterima? | | |
| Q-06 | Format demo/presentasi? | | |
| Q-07 | Batas nominal/anggaran per periode? | | |
| Q-08 | Ketentuan format laporan (kop/tanda tangan)? | | |
| Q-09 | Tanggal mulai efektif pengerjaan? | | |

---

## Risiko yang Dipantau

| ID | Risiko | Fase terkait | Status mitigasi |
| --- | --- | --- | --- |
| R-01 | Waktu kurang | semua | `[ ]` |
| R-03 | Konflik merge di routes/layout | F0, F3, F4 | `[ ]` |
| R-04 | Izin folder storage/volume | F1, F15 | `[ ]` |
| R-05 | HTTPS gagal (DNS/firewall) | F15 | `[ ]` |
| R-06 | Secret bocor | F0, F15 | `[ ]` |
| R-07 | Tailwind Breeze bentrok Bootstrap | F1 | `[ ]` |
| R-08 | Route lupa otorisasi | F3, F14 | `[ ]` |
| R-10 | Anggota tak paham bagiannya | F16 | `[ ]` |
