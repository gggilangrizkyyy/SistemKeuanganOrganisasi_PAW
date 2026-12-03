# Pengujian — Rencana dan Hasil

> **Status:** kerangka dari F0. Diisi bertahap mulai F5 dan dilengkapi pada **F14**.
> Acuan: PRD Bab 14 (TC-01…TC-25, TC-S01…S14, TC-D01…D04, TC-N01…N02).

## 1. Pendekatan

1. **Feature test PHPUnit** untuk aturan bisnis, transisi status, saldo, validasi, dan hak akses.
2. **Uji manual terstruktur** untuk UI, responsivitas, usability, keamanan, dan deployment.
3. Setiap hasil dicatat dengan ID, tanggal, penguji, dan bukti (screenshot/log).

## 2. Perintah

```bash
# seluruh test
docker compose exec app php artisan test

# kelompok tertentu
docker compose exec app php artisan test --filter=BalanceTest

# gaya kode
docker compose exec app ./vendor/bin/pint --test
```

## 3. Cakupan otomatis wajib (NFR-07)

| Aturan | Test | Status |
| --- | --- | --- |
| BR-01 nominal > 0 | TC-04, TC-07 | `[ ]` |
| BR-03 transisi status | TC-12, TC-14, TC-20 | `[ ]` |
| BR-04 rumus saldo | TC-15, TC-16 | `[ ]` |
| BR-05 edit terverifikasi + audit | TC-17, TC-18 | `[ ]` |
| BR-06 kategori unik/terpakai | TC-01–TC-03 | `[ ]` |
| BR-07 validasi berkas | TC-08–TC-10 | `[ ]` |
| BR-08 alasan penolakan | TC-13 | `[ ]` |
| BR-09 syarat bukti | TC-11 | `[ ]` |
| BR-11 hapus terverifikasi | TC-19 | `[ ]` |
| BR-12 transaksi terkunci | TC-20 | `[ ]` |

## 4. Format catatan hasil

| ID | Skenario | Hasil diharapkan | Hasil aktual | Status | Tanggal | Penguji | Bukti |
| --- | --- | --- | --- | --- | --- | --- | --- |
| TC-01 | Tambah kategori valid | Tersimpan & tampil | | `[ ]` | | | |
| TC-02 | Kategori duplikat | Ditolak | | `[ ]` | | | |
| TC-03 | Hapus kategori terpakai | Ditolak + opsi nonaktif | | `[ ]` | | | |
| … | … | … | | | | | |

## 5. Uji keamanan & deployment

- Keamanan: TC-S01…TC-S14 (403 per role, bcrypt, curl invalid, SQLi, XSS, CSRF, secret, path berkas, throttle, port scan).
- Deployment: TC-D01…TC-D04 (compose ps/logs, persistensi volume, restart VPS, HTTPS).
- Non-fungsional: TC-N01 (1.000 transaksi ≤ 3 detik, ≤ 15 query), TC-N02 (usability ≤ 2 menit).

## 6. Kesimpulan kelulusan

Diisi pada F14: jumlah test lulus/gagal, bug terbuka, dan pernyataan kesiapan demo (M-01, M-02).
