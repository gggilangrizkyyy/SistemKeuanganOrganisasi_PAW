## Ringkasan

<!-- Jelaskan apa yang diubah dan mengapa. -->

## Kebutuhan terkait

<!-- Contoh: FR-04, BR-07, TC-09 -->

- FR:
- BR:
- TC:

## Cara menguji

<!-- Langkah reproduksi / perintah yang dijalankan reviewer. -->

1.
2.

## Jenis perubahan

- [ ] Fitur baru (`feat`)
- [ ] Perbaikan bug (`fix`)
- [ ] Dokumentasi (`docs`)
- [ ] Test (`test`)
- [ ] Refactor (`refactor`)
- [ ] Konfigurasi/tooling (`chore`)

## Checklist

- [ ] Berjalan di Docker lokal tanpa error
- [ ] Acceptance criteria terkait lulus
- [ ] Feature test ditulis/diperbarui dan `php artisan test` hijau
- [ ] `./vendor/bin/pint --test` bersih
- [ ] Pemeriksaan hak akses (403) diuji untuk route baru
- [ ] Tidak ada logika bisnis di Blade; validasi di Form Request
- [ ] Tidak ada secret / `.env` / berkas bukti ikut ter-commit
- [ ] Screenshot dilampirkan untuk perubahan UI
- [ ] `checkpoint.md` diperbarui

## Screenshot / bukti

<!-- Tempel screenshot atau output test. -->
