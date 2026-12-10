# Pengujian — Rencana dan Hasil

> **Status:** F14 selesai — 6 Desember 2026. F17 opsional selesai — 10 Desember 2026.
> **Acuan:** PRD Bab 14 (TC-01…TC-25, TC-S01…S14, TC-D01…D04, TC-N01…N02).
> **Penguji:** pengujian otomatis dijalankan oleh tim melalui Docker Compose; uji browser dijalankan dengan Chrome headless (Puppeteer) dan Firefox (Playwright).

## 1. Lingkungan pengujian

| Item | Nilai |
| --- | --- |
| Aplikasi | Laravel 12.75, PHP 8.4.28 |
| Database uji otomatis | SQLite in-memory (`phpunit.xml`) |
| Database uji manual | PostgreSQL 16 di Docker Compose |
| Web server | Caddy 2 (`http://localhost`) |
| Browser | Chrome terbaru (Puppeteer) dan Firefox terbaru (Playwright) |
| Tanggal eksekusi | 6 Desember 2026 (F14); 10 Desember 2026 (F17) |
| Zona waktu | Asia/Jakarta |

## 2. Ringkasan hasil

| Pemeriksaan | Hasil |
| --- | --- |
| `php artisan test` | **195 lulus, 0 gagal (1.218 assertions)** |
| `./vendor/bin/pint --test` | **100 file, 0 pelanggaran gaya** |
| Uji layout 360/768/1280 px (Chrome) | **15/15 pemeriksaan lulus** |
| axe-core WCAG 2.0/2.1 A–AA (Chrome) | **22 pemindaian, 0 pelanggaran** |
| Uji layout 360/768/1280 px (Firefox) | **21/21 pemeriksaan lulus** |
| axe-core WCAG 2.0/2.1 A–AA (Firefox) | **8 pemindaian, 0 pelanggaran** |
| Uji manual login/logout/Back (TC-24) | **Lulus** |
| Performa 1.000 transaksi (TC-N01) | **Lulus** (dashboard dan daftar < 3 detik; daftar ≤ 15 query) |
| Bug blocker terbuka | **Tidak ada** |

## 3. Perintah pengujian

```bash
# seluruh test
docker compose exec app php artisan test

# kelompok tertentu
docker compose exec app php artisan test --filter=SecurityTest

# gaya kode
docker compose exec app ./vendor/bin/pint --test

# seeding ulang data demo
docker compose exec app php artisan migrate:fresh --seed
```

## 4. Hasil otomatis test case fungsional (TC-01…TC-25)

| ID | Skenario | Test utama | Status |
| --- | --- | --- | --- |
| TC-01 | Tambah kategori valid | `CategoryManagementTest::test_bendahara_can_create_category` | Lulus |
| TC-02 | Kategori duplikat pada jenis sama | `CategoryManagementTest::test_category_name_must_be_unique_per_type_case_insensitively` | Lulus |
| TC-03 | Hapus kategori terpakai / nonaktifkan | `CategoryManagementTest::test_category_used_by_soft_deleted_transaction_cannot_be_deleted`, `test_unused_category_can_be_deleted`, `test_bendahara_can_toggle_category_active_state` | Lulus |
| TC-04 | Nominal 0 dan negatif ditolak | `TransactionManagementTest::test_amount_must_be_positive`, `test_amount_must_be_numeric` | Lulus |
| TC-05 | Kategori beda jenis ditolak | `TransactionManagementTest::test_category_type_must_match_transaction_type` | Lulus |
| TC-06 | Tanggal masa depan ditolak | `TransactionManagementTest::test_transaction_date_cannot_be_in_the_future` | Lulus |
| TC-07 | Pengeluaran valid tersimpan sebagai draft | `TransactionManagementTest::test_bendahara_can_store_expense_as_draft` | Lulus |
| TC-08 | Unggah PDF/JPG/PNG valid | `AttachmentManagementTest::test_bendahara_can_upload_pdf_under_2mb`, `test_bendahara_can_upload_jpg_and_png` | Lulus |
| TC-09 | `.exe`, `.svg`, dan berkas > 2 MB ditolak | `AttachmentManagementTest::test_upload_rejects_exe_and_svg`, `test_upload_rejects_file_over_2mb` | Lulus |
| TC-10 | Nama ganda `x.php.jpg` / MIME tidak cocok | `AttachmentManagementTest::test_upload_rejects_double_extension`, `test_upload_rejects_mime_extension_mismatch` | Lulus |
| TC-11 | Ajukan tanpa bukti ditolak | `VerificationTest::test_submit_without_attachment_is_rejected`, `TransactionManagementTest::test_submit_requires_at_least_one_attachment` | Lulus |
| TC-12 | Ketua menyetujui transaksi menunggu | `VerificationTest::test_ketua_can_approve_pending_transaction` | Lulus |
| TC-13 | Alasan penolakan minimal 10 karakter | `VerificationTest::test_ketua_can_reject_with_reason`, `test_reject_requires_reason_of_at_least_10_characters` | Lulus |
| TC-14 | Verifikasi transisi tidak valid ditolak | `VerificationTest::test_approve_requires_pending_status`, `test_service_rejects_double_approval_with_stale_instance` | Lulus |
| TC-15 | Saldo seed Rp 1.250.000 | `DashboardTest::test_dashboard_shows_seeded_balance_of_1250000` | Lulus |
| TC-16 | Draft/menunggu/ditolak tidak mengubah saldo | `DashboardTest::test_draft_pending_and_rejected_transactions_do_not_change_balance` | Lulus |
| TC-17 | Edit terverifikasi tanpa alasan ditolak | `TransactionManagementTest::test_edit_verified_requires_reason`, `test_tc17_editing_verified_without_reason_is_rejected_and_not_logged` | Lulus |
| TC-18 | Edit terverifikasi dengan alasan + audit | `TransactionManagementTest::test_edit_verified_with_reason_resets_status_and_writes_audit`, `test_tc18_edit_verified_with_reason_records_old_and_new_values` | Lulus |
| TC-19 | Hapus terverifikasi dengan alasan + audit | `TransactionManagementTest::test_verified_transaction_delete_with_reason_is_audited`, `test_tc19_delete_verified_with_reason_is_audited` | Lulus |
| TC-20 | Transaksi menunggu terkunci | `TransactionManagementTest::test_pending_transaction_cannot_be_edited_or_deleted` | Lulus |
| TC-21 | Total laporan 1–31 Okt 2026 | `ReportTest::test_period_totals_match_manual_calculation_and_only_count_verified` | Lulus |
| TC-22 | Periode kosong / tanggal awal > akhir | `ReportTest::test_empty_period_shows_empty_state_without_error`, `test_invalid_date_range_is_rejected` | Lulus |
| TC-23 | Kombinasi filter + paginasi | `SearchFilterTest::test_tc23_combined_filters_return_only_matching_rows`, `test_filters_survive_pagination_with_query_string` | Lulus |
| TC-24 | Login valid/salah, akses tanpa login, logout lalu Back | `Auth\AuthenticationTest`, `Security\AuthenticationSecurityTest`, uji browser §7.1 | Lulus |
| TC-25 | Semua halaman pada 360/768/1280 px | `AccessibilityTest`, uji browser §7.2–7.3 | Lulus |

### 4.1 Fitur opsional F17 (FR-12)

| ID | Skenario | Test utama | Status |
| --- | --- | --- | --- |
| TC-26 | Ekspor CSV periode terpilih oleh Bendahara dan Ketua | `ReportExportTest::test_bendahara_and_ketua_can_export_csv`, `test_csv_orders_transactions_chronologically_and_contains_header_columns` — hanya transaksi terverifikasi, ringkasan tepat, urut kronologis | Lulus |
| TC-27 | Ekspor PDF periode terpilih oleh Bendahara dan Ketua | `ReportExportTest::test_bendahara_can_export_pdf`, `test_ketua_can_export_pdf` — `application/pdf`, berkas diawali `%PDF` | Lulus |
| TC-28 | Validasi ekspor dan keamanan CSV | `ReportExportTest::test_invalid_export_format_is_rejected`, `test_invalid_period_is_rejected_for_export`, `test_csv_escapes_spreadsheet_formulas_from_user_input`, `test_empty_period_exports_csv_without_error` | Lulus |
| TC-29 | Profil dan ganti password | `ProfileTest` — kedua role dapat membuka profil, nama/email tervalidasi dan tersimpan, email duplikat ditolak, `role_id` tidak dapat diubah, password lama wajib benar, konfirmasi/minimal 8 karakter, login dengan password baru berhasil | Lulus |

Smoke test live melalui Caddy: login Bendahara → `GET /profil` **200** → `GET /laporan/ekspor?format=csv&date_from=2026-10-01&date_to=2026-10-31` **200** (`text/csv`, ringkasan + rincian) → `format=pdf` **200** (`application/pdf`, 880.193 byte, diawali `%PDF`).

## 5. Hasil uji keamanan dan hak akses (TC-S01…TC-S14)

| ID | Skenario | Bukti / hasil | Status |
| --- | --- | --- | --- |
| TC-S01 | Ketua tidak boleh menulis kategori/transaksi/menghapus bukti | `CategoryManagementTest::test_ketua_is_forbidden_from_every_category_write_route`, `TransactionManagementTest::test_ketua_is_forbidden_from_every_transaction_write_route`, `AttachmentManagementTest::test_ketua_cannot_delete_attachment` → **403** | Lulus |
| TC-S02 | Bendahara tidak boleh membuka verifikasi/audit | `VerificationTest::test_bendahara_cannot_view_verification_queue`, `test_bendahara_cannot_approve_or_reject`, `AuditLogTest::test_bendahara_cannot_access_audit_logs` → **403** | Lulus |
| TC-S03 | Tanpa login diarahkan ke login; bukti tidak terkirim | `ExampleTest`, `AttachmentManagementTest::test_guest_cannot_access_attachment`, test guest pada setiap modul → **302 ke `/login`** | Lulus |
| TC-S04 | Password berupa hash bcrypt `$2y$` | `Auth\AuthenticationTest::test_stored_password_is_a_bcrypt_hash` — awalan `$2y$` dan `Hash::check` benar | Lulus |
| TC-S05 | Request langsung dengan nominal negatif/kosong ditolak backend | `TransactionManagementTest` (amount, category, date, description) → validasi 422/redirect dengan error | Lulus |
| TC-S06 | `' OR 1=1 --` diperlakukan sebagai teks | `SearchFilterTest::test_keyword_is_treated_as_plain_text_not_sql` → hasil kosong, tanpa error SQL | Lulus |
| TC-S07 | `<script>alert(1)</script>` tampil sebagai teks | `SecurityTest::test_script_payload_in_description_is_escaped_on_index`, `..._on_show_page` → tag di-escape | Lulus |
| TC-S08 | POST tanpa token CSRF | `SecurityTest::test_post_without_csrf_token_is_rejected` → **HTTP 419**, data tidak tersimpan | Lulus |
| TC-S09 | Tidak ada `.env`/secret di repository | `git ls-files` tidak memuat `.env`, `.pem`, atau `.key`; `.env` diabaikan `.gitignore`; `.env.example` dan `src/.env.example` tersedia | Lulus |
| TC-S10 | Path berkas bukti tidak dapat diakses langsung | `AttachmentManagementTest::test_attachment_not_accessible_via_public_url`; uji browser `GET /storage/attachments/1/seed-iuran-anggota.pdf` → **403** | Lulus |
| TC-S11 | Login gagal ke-6 dibatasi | `Security\AuthenticationSecurityTest::test_login_is_throttled_after_five_failures` → **HTTP 429** | Lulus |
| TC-S12 | Hanya 80/443 terbuka; PostgreSQL tertutup; `APP_DEBUG=false` | `docker inspect` menunjukkan `db` dan `app` tanpa port host (`null`); hanya `web` memetakan 80/443. Port 5432 pada mesin uji berasal dari instalasi PostgreSQL lokal terpisah, bukan container. Pemeriksaan port VPS dan `APP_DEBUG=false` produksi dilakukan pada **F15**. | Sebagian (lokal lulus; produksi F15) |
| TC-S13 | Seluruh data seed fiktif | `SeededDatabaseTest::test_seeded_users_use_fictional_identities` — nama berakhiran `Fiktif`, email `@himatif.test` | Lulus |
| TC-S14 | Tidak ada fitur ubah/hapus audit log | `AuditLogTest::test_audit_logs_have_no_update_or_delete_routes` — hanya route `GET /audit-logs` | Lulus |

## 6. Deployment dan non-fungsional (TC-D01…TC-N02)

| ID | Skenario | Hasil aktual | Status |
| --- | --- | --- | --- |
| TC-D01 | `docker compose ps` dan log app | `app` Up, `db` Up (healthy), `web` Up; log app tanpa error/warning | Lulus (lokal) |
| TC-D02 | `down` lalu `up -d`, data tetap ada | Sebelum: 7 transaksi, 2 bukti. Sesudah: 7 transaksi, 2 bukti; kedua berkas bukti tetap ada di volume `app_storage` | Lulus (lokal) |
| TC-D03 | Restart VPS menyalakan container otomatis | `restart: unless-stopped` sudah ada pada `app`, `web`, dan `db`; uji restart VPS sebenarnya dilakukan pada **F15** | Tertunda ke F15 |
| TC-D04 | HTTPS valid dan HTTP dialihkan | Caddy lokal masih `auto_https off` pada `:80`; domain + HTTPS produksi diuji pada **F15** | Tertunda ke F15 |
| TC-N01 | 1.000 transaksi: dashboard/daftar ≤ 3 detik, daftar ≤ 15 query | `PerformanceTest::test_one_thousand_transactions_stay_within_performance_budget` — lulus; seluruh test (termasuk pembuatan 1.000 baris) selesai < 1 detik | Lulus |
| TC-N02 | 3 anggota non-pengembang mencatat pemasukan + bukti ≤ 2 menit | Belum dijalankan karena memerlukan 3 pengguna manusia. Prosedur: login Bendahara → Transaksi → Tambah Pemasukan → isi form → unggah bukti → simpan; catat waktu dan bantuan yang diberikan. Dijadwalkan sebelum demo pada **F16**. | Dijadwalkan |

## 7. Uji manual browser

### 7.1 TC-24 — login, logout, dan tombol Back

Uji dilakukan dengan Chrome headless terhadap aplikasi berjalan di `http://localhost`.

| Langkah | Hasil |
| --- | --- |
| Login dengan password salah | Tetap di `/login`; pesan **“Email atau password salah.”**; kolom password bertipe `password` (tidak terbaca) |
| Login dengan kredensial valid | Diarahkan ke `/dashboard`, judul **Dashboard** tampil |
| Buka `/transactions`, lalu klik **Keluar** | Diarahkan ke `/login`; menu internal tidak lagi tampil |
| Tekan tombol **Back** setelah logout | Tetap di `/login`; tidak ada KPI/dashboard yang tampil |
| Buka `/dashboard` langsung tanpa sesi | Dialihkan ke `/login` |

Respons halaman terautentikasi juga mengirim `Cache-Control: no-store, no-cache, must-revalidate, max-age=0` dan `Pragma: no-cache` melalui `PreventBackHistory`, sehingga browser tidak menampilkan halaman lama dari cache.

**Bukti:** [tc24-login-error.png](evidence/tc24-login-error.png) · [tc24-after-back.png](evidence/tc24-after-back.png)

### 7.2 TC-25 — Chrome, 360/768/1280 px

Uji otomatis Puppeteer pada dashboard, transaksi, laporan, audit, dan detail transaksi:

- **15/15 pemeriksaan layout lulus**.
- Tidak ada scroll horizontal pada dokumen di ketiga breakpoint.
- KPI dashboard 1 kolom (360 px), 2 kolom (768 px), 4 kolom (1280 px).
- Dua grafik laporan menumpuk di bawah 992 px dan berdampingan pada 1280 px.
- Filter transaksi terlipat di mobile dan dapat dibuka; tabel tetap berada dalam `.table-responsive`.
- Navbar hamburger tampil dan berfungsi di 360 px, kembali normal di 1280 px.
- Target sentuh minimum 40–44 px terpenuhi.
- Mode terang dan gelap diuji pada seluruh halaman; pilihan tema bertahan setelah reload dan mode Otomatis mengikuti `prefers-color-scheme`.
- **axe-core**: 22 pemindaian (8 halaman terautentikasi + login; terang/gelap; desktop dan mobile) → **0 pelanggaran**.

**Bukti:** [dashboard 360 px](evidence/tc25-dashboard-360-light.png) · [dashboard 1280 px mode gelap](evidence/tc25-dashboard-1280-dark.png)

### 7.3 TC-25 — Firefox

Uji Playwright Firefox dijalankan pada dashboard, transaksi, detail transaksi, kategori, laporan, verifikasi, dan audit dengan breakpoint 360, 768, dan 1280 px:

- **21/21 pemeriksaan layout lulus**.
- Tidak ada scroll horizontal di semua halaman dan breakpoint.
- Tabel tetap `table-responsive`; navbar memakai mode hamburger di bawah 992 px dan menu penuh di atasnya.
- Hamburger berhasil membuka menu pada 360 px.
- **axe-core**: 8 pemindaian (dashboard, transaksi, laporan, audit; mode terang/gelap pada 1280 px) → **0 pelanggaran**.

**Bukti:** [dashboard Firefox 360 px](evidence/tc25-firefox-dashboard-360-light.png)

## 8. Cakupan aturan bisnis wajib (NFR-07)

| Aturan | Test case | Status |
| --- | --- | --- |
| BR-01 nominal > 0 | TC-04, TC-07 | Lulus |
| BR-03 transisi status | TC-12, TC-14, TC-20 | Lulus |
| BR-04 rumus saldo | TC-15, TC-16 | Lulus |
| BR-05 edit terverifikasi + audit | TC-17, TC-18 | Lulus |
| BR-06 kategori unik/terpakai | TC-01–TC-03 | Lulus |
| BR-07 validasi berkas | TC-08–TC-10 | Lulus |
| BR-08 alasan penolakan | TC-13 | Lulus |
| BR-09 syarat bukti | TC-11 | Lulus |
| BR-11 hapus terverifikasi | TC-19 | Lulus |
| BR-12 transaksi terkunci | TC-20 | Lulus |

## 9. Bug yang ditemukan dan diperbaiki pada F14

| Bug | Dampak | Perbaikan | Bukti |
| --- | --- | --- | --- |
| Berkas bukti hasil seeder tidak ada di disk privat | Pratinjau/unduh bukti seed menghasilkan **404** saat demo | `TransactionAttachmentSeeder` menulis PDF contoh dari `database/seeders/fixtures/bukti-contoh.pdf`, memakai `updateOrCreate`, dan mengatur izin baca `0644/0755` agar php-fpm dapat membaca berkas yang dibuat sebagai root | `SeededDatabaseTest::test_seed_writes_attachment_files_to_private_disk`; uji browser `GET /attachments/1` → **200**, `application/pdf`, 607 byte; `/storage/...` → **403** |

## 10. Kesimpulan

- Seluruh test otomatis prioritas Must dan fitur opsional F17 lulus: **195 test, 1.218 assertions, 0 gagal**.
- Pint bersih pada **100 file** (NFR-06).
- Uji aksesibilitas dan responsif Chrome: **0 pelanggaran axe**, 15/15 layout lulus.
- TC-24 dan TC-N01 terverifikasi; TC-25 terverifikasi di Chrome dan Firefox.
- TC-26–TC-29 (ekspor CSV/PDF, profil, ganti password) lulus otomatis dan smoke test live.
- TC-D03, TC-D04, dan TC-N02 bergantung pada lingkungan produksi/tim manusia dan dijadwalkan pada F15–F16; tidak ada bug blocker yang menghalangi demo.
