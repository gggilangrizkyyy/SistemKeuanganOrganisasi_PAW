# YAKUSA — Yakin Kas Selalu Aman

**YAKUSA** (Yakin Kas Selalu Aman) adalah aplikasi web pencatatan keuangan organisasi mahasiswa (studi kasus **HIMATIF**, seluruh data fiktif). Mencatat pemasukan dan pengeluaran, melampirkan bukti, memverifikasi transaksi, menghitung saldo otomatis, serta menyajikan grafik dan laporan.

> **Status:** F0–F14 dan F17 selesai. Laravel 12 + Breeze + layout Bootstrap 5 berjalan di Docker, dengan skema PostgreSQL, model, seeder data uji, otorisasi dua role, komponen UI, modul kategori dan transaksi, unggah/pratinjau bukti, verifikasi transaksi, dashboard saldo otomatis, laporan dan grafik Chart.js, jejak audit otomatis, pencarian dan filter lengkap, tampilan responsif, mode gelap, aksesibilitas WCAG AA, ekspor laporan CSV/PDF, profil dan ganti password, serta pengujian otomatis dan manual yang terdokumentasi di `docs/testing.md`. F15 (deploy VPS/HTTPS) dan F16 (dokumentasi akhir/presentasi) masih terbuka.
> Papan progres lengkap ada di [`checkpoint.md`](checkpoint.md).

## Prinsip utama

1. **Saldo hanya dihitung dari transaksi terverifikasi** yang tidak di-soft-delete.
2. Setiap perubahan pada transaksi terverifikasi tercatat di **audit trail**.
3. Dua role: **Bendahara** (pencatat) dan **Ketua/Pengawas** (pemverifikasi dan pemantau).

## Stack

| Komponen | Versi / pilihan |
| --- | --- |
| Bahasa | PHP 8.3+ |
| Framework | Laravel 11/12 (monolit MVC, tanpa SPA/queue/WebSocket) |
| Database | PostgreSQL 16 |
| Tampilan | Blade + Bootstrap 5.3 + Bootstrap Icons + Chart.js 4 |
| Ekspor PDF | `barryvdh/laravel-dompdf` (FR-12 opsional) |
| Autentikasi | Laravel Breeze (registrasi publik dinonaktifkan) |
| Deployment | Docker Compose + Caddy (HTTPS otomatis) di VPS Linux |
| Zona waktu | Asia/Jakarta (WIB) |

## Struktur repository

```
.
├── src/                  # aplikasi Laravel (F1)
├── database/             # artefak DB: ERD, dump skema, contoh query (F2)
├── docker/               # Caddyfile & entrypoint (F1)
├── docs/
│   ├── deployment.md     # panduan deploy (F15)
│   └── testing.md        # rencana & hasil uji (F14)
├── .github/              # template Pull Request
├── Dockerfile            # (F1)
├── compose.yaml          # (F1)
├── .env.example
├── .gitignore
├── PRD.md                # kebutuhan produk lengkap
├── design.md             # design system UI
├── checkpoint.md         # fase & to-do pengerjaan
└── README.md
```

## Prasyarat

- **Docker Desktop** + Docker Compose (jalur utama)
- **Git**
- Opsional untuk kerja tanpa Docker: PHP 8.3+, Composer, PostgreSQL 16

## Menjalankan secara lokal

Prasyarat: **Docker Desktop** aktif.

```bash
cp .env.example .env

# Buat APP_KEY (salin hasilnya ke APP_KEY=... di .env):
docker run --rm -v "$PWD/src:/app" -w /app composer:2 php artisan key:generate --show

# Isi juga DB_PASSWORD di .env, lalu:
docker compose up -d --build
```

Aplikasi: `http://localhost` · halaman login: `http://localhost/login`.
Migrasi berjalan otomatis saat container `app` start (`RUN_MIGRATIONS=true`).

Akun demo dibuat oleh seeder (`php artisan migrate:fresh --seed`); lihat `SEED_BENDAHARA_*` dan `SEED_KETUA_*` di `.env.example`.

### Perintah harian

```bash
docker compose ps
docker compose logs -f app
docker compose exec app php artisan migrate
docker compose exec app php artisan test
docker compose exec app ./vendor/bin/pint
```

## Akun demo (data fiktif)

| Role | Email | Password |
| --- | --- | --- |
| Bendahara | `bendahara@yakusa.test` | dari `SEED_BENDAHARA_PASSWORD` di `.env` |
| Ketua/Pengawas | `ketua@yakusa.test` | dari `SEED_KETUA_PASSWORD` di `.env` |

Akun dibuat lewat seeder; tidak ada registrasi publik (BR-13).

## Dokumentasi

| Dokumen | Isi |
| --- | --- |
| [`PRD.md`](PRD.md) | Kebutuhan fungsional, aturan bisnis, rancangan data/endpoint, rencana uji |
| [`design.md`](design.md) | Token warna, tipografi, komponen, layout responsif, aksesibilitas |
| [`checkpoint.md`](checkpoint.md) | Fase F0–F17, to-do, matriks FR → fase → test |
| [`CONTRIBUTING.md`](CONTRIBUTING.md) | Aturan branch, commit, PR, dan Definition of Done |
| [`docs/deployment.md`](docs/deployment.md) | Langkah deploy VPS + HTTPS |
| [`docs/testing.md`](docs/testing.md) | Rencana dan hasil pengujian |

## Tim

Pembagian vertikal (migration → model → controller → view → test) sesuai PRD 15.1; ganti nama di bawah dengan anggota sebenarnya.

| Anggota | Peran | Fokus |
| --- | --- | --- |
| Anggota 1 | Koordinator & DevOps | Repo, Docker, Caddy, VPS, HTTPS, `docs/deployment.md` |
| Anggota 2 | Auth, hak akses, layout | Breeze, `EnsureRole`, Policy, layout Bootstrap, dashboard |
| Anggota 3 | Data & kategori | Migration roles/users/categories, seeder, ERD, CRUD kategori |
| Anggota 4 | Transaksi | Migration transactions, pencatatan, filter/cari, alur status |
| Anggota 5 | Bukti, verifikasi, audit | Upload aman, verifikasi, Observer & audit log |
| Anggota 6 | Saldo, laporan, pengujian | `BalanceService`, grafik/laporan, feature test, `docs/testing.md` |

## Lisensi

Proyek tugas besar akademik. Data dan nama yang dipakai bersifat fiktif.
