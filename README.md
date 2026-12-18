# YAKUSA — Yakin Kas Selalu Aman

**YAKUSA (Yakin Kas Selalu Aman)** adalah aplikasi web Sistem Keuangan Organisasi untuk studi kasus **HIMATIF** *(seluruh data pada aplikasi bersifat fiktif)*. Aplikasi ini mendukung pencatatan pemasukan dan pengeluaran, unggah bukti transaksi, verifikasi oleh pihak berwenang, perhitungan saldo otomatis, grafik & laporan (CSV/PDF), serta jejak audit perubahan.

- **URL Aplikasi:** https://kashimatif.my.id/login
- **Repository:** https://github.com/gggilangrizkyyy/SistemKeuanganOrganisasi_PAW
- **Mata Kuliah:** Pengembangan Aplikasi Web — Kelompok 5 (B5), Jurusan Informatika, Fakultas Sains dan Teknologi, UIN Sunan Gunung Djati Bandung (2026)

---

## Prinsip Utama & Aturan Bisnis

1. **Pemisahan Peran:** **Bendahara** mencatat transaksi dan mengunggah bukti; **Ketua/Pengawas** memeriksa dan memverifikasi transaksi.
2. **Saldo dari Transaksi Sah:** Dihitung terpusat oleh `BalanceService` **hanya dari transaksi berstatus Terverifikasi** (tidak termasuk *Draft*, *Menunggu Verifikasi*, *Ditolak*, maupun *soft-delete*).
3. **Alur Status & Kunci:** Transaksi baru berstatus *Draft*; pengajuan wajib memiliki minimal 1 bukti; status *Menunggu Verifikasi* terkunci; perubahan/penghapusan transaksi *Terverifikasi* wajib menyertakan alasan ($\ge 10$ karakter), mengembalikan status ke *Menunggu Verifikasi* (jika diubah), dan tercatat di audit log.
4. **Keamanan Berlapis:** Hash *bcrypt*, pembatasan login (HTTP 429 setelah 5 gagal), CSRF (419), middleware peran & *Policy* (403), `PreventBackHistory`, serta penyimpanan bukti di **disk privat** (`storage/app/private/attachments/{id_transaksi}/`) dengan nama UUID acak.
5. **Audit Trail Immutable:** `TransactionObserver` mencatat nilai lama & baru ke `transaction_audit_logs` (`JSONB`); tidak ada route ubah/hapus log.

---

## Teknologi yang Digunakan

| Komponen | Teknologi / Keterangan |
| --- | --- |
| Bahasa & Framework | PHP 8.4 (8.4.28 saat uji), Laravel 12 (12.75 saat uji; monolit MVC + Service, Policy, Observer) |
| Database | PostgreSQL 16 (pengujian otomatis memakai SQLite in-memory) |
| Frontend | Blade, Bootstrap 5.3, Bootstrap Icons, JavaScript (mode terang/gelap/otomatis) |
| Grafik & Ekspor | Chart.js 4, `barryvdh/laravel-dompdf` (ekspor laporan CSV & PDF) |
| Autentikasi | Laravel Breeze (registrasi publik dinonaktifkan) |
| Deployment | Docker Compose (`compose.yaml` & `compose.prod.yaml`), Caddy 2 (HTTPS otomatis) di VPS Ubuntu 26.04 |
| Pengujian | PHPUnit, Laravel Pint, Puppeteer (Chrome), Playwright (Firefox), axe-core |
| Zona Waktu | `Asia/Jakarta` (WIB) |

---

## Struktur Repository

```text
.
├── src/                  # Aplikasi Laravel 12 (Controllers, Services, Policies, Views, Tests)
├── database/             # Artefak DB: ERD, schema.sql, contoh query
├── docker/               # Caddyfile (dev & prod) dan entrypoint container
├── docs/
│   ├── deployment.md     # Panduan deployment VPS + HTTPS
│   └── testing.md        # Rencana & hasil pengujian
├── .github/              # Template Pull Request
├── Dockerfile
├── compose.yaml          # Konfigurasi Docker Compose (pengembangan)
├── compose.prod.yaml     # Konfigurasi Docker Compose (produksi)
├── .env.example
├── PRD.md                # Kebutuhan produk & aturan bisnis
├── design.md             # Design system UI & aksesibilitas
├── checkpoint.md         # Progres fase F0–F17 & to-do
└── README.md