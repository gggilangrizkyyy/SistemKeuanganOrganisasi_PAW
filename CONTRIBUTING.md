# Panduan Kontribusi

Aturan kerja tim untuk proyek YAKUSA (Yakin Kas Selalu Aman). Ringkasan dari PRD Bab 15.2 dan Definition of Done.

## 1. Model branch

| Branch | Fungsi | Aturan |
| --- | --- | --- |
| `main` | Stabil, siap deploy | Hanya menerima merge dari `develop` di akhir milestone |
| `develop` | Integrasi | Hanya menerima merge dari `feature/*` lewat Pull Request |
| `feature/*` | Satu fitur/isu | Dibuat dari `develop`, mis. `feature/fr01-kategori` |
| `fix/*` | Perbaikan bug | mis. `fix/saldo-pembulatan` |
| `docs/*` | Dokumentasi | mis. `docs/deployment` |

Tidak ada push langsung ke `main` dan `develop`. Aktifkan branch protection di GitHub (Settings → Branches) karena tidak bisa diatur dari repository lokal.

## 2. Alur kerja

```bash
git checkout develop
git pull origin develop
git checkout -b feature/fr04-upload-bukti

# ... kerjakan fitur + test ...

git add .
git commit -m "feat: validasi tipe dan ukuran bukti (FR-04)"
git push -u origin feature/fr04-upload-bukti
# buka Pull Request ke develop
```

Sebelum membuka PR: `git pull origin develop`, selesaikan konflik di branch sendiri, jalankan `php artisan test` dan `./vendor/bin/pint --test`.

## 3. Konvensi commit

Format: `jenis: ringkasan imperatif`

| Jenis | Dipakai untuk |
| --- | --- |
| `feat` | Fitur baru |
| `fix` | Perbaikan bug |
| `docs` | Dokumentasi |
| `test` | Menambah/memperbaiki test |
| `refactor` | Perubahan struktur tanpa mengubah perilaku |
| `chore` | Konfigurasi, dependency, tooling |

Contoh:
- `feat: tambah CRUD kategori dengan validasi unik per jenis (FR-01)`
- `fix: kecualikan transaksi soft-deleted dari perhitungan saldo (BR-04)`
- `test: feature test transisi status verifikasi (TC-14)`

Satu commit = satu perubahan logis. Sebutkan ID FR/BR/TC bila relevan.

## 4. Aturan Pull Request

- Judul mengikuti konvensi commit.
- Deskripsi memuat: **ID kebutuhan** (FR/BR), **cara menguji**, dan **screenshot** untuk perubahan UI.
- Minimal **1 persetujuan reviewer** (lihat pasangan reviewer di PRD 15.1).
- Ukuran diff idealnya **< 400 baris**; pecah bila lebih besar.
- Wajib lulus: `php artisan test`, `./vendor/bin/pint --test`, aplikasi jalan di Docker lokal.
- Jangan mencampur refactor besar dengan fitur baru.

## 5. Kepemilikan file bersama

- `src/routes/web.php`: satu pemilik per bagian, dipisah komentar:
  ```php
  // --- Kategori (Anggota 3) ---
  // --- Transaksi (Anggota 4) ---
  // --- Bukti & Verifikasi (Anggota 5) ---
  // --- Laporan & Audit (Anggota 6) ---
  ```
- `src/resources/views/layouts/app.blade.php`: Anggota 2 (auth & layout).
- Perubahan pada file bersama sebaiknya lewat PR kecil dan diberi tahu di grup.

## 6. Definition of Done

Sebuah tugas/fitur dianggap selesai bila:

- [ ] Kode berjalan di Docker lokal tanpa error.
- [ ] Acceptance criteria terkait (PRD Bab 7) lulus.
- [ ] Feature test terkait ditulis dan hijau (NFR-07).
- [ ] Pemeriksaan hak akses 403 diuji untuk route baru (NFR-S03).
- [ ] Tidak ada logika bisnis di Blade; validasi ada di Form Request (NFR-06, NFR-S02).
- [ ] `./vendor/bin/pint --test` bersih.
- [ ] Pull Request disetujui minimal 1 reviewer.
- [ ] Dokumentasi diperbarui bila perilaku berubah.
- [ ] Checkbox terkait di `checkpoint.md` dicentang.

## 7. Keamanan

- Jangan commit `.env`, kredensial, atau berkas bukti transaksi.
- Gunakan hanya data fiktif di seeder dan screenshot (NFR-S07).
- Laporkan kebocoran secret ke koordinator; ganti nilai yang bocor.
