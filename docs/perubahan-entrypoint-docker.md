# Perubahan Perbaikan Entrypoint Docker

## Masalah

Container `app` terus restart dengan pesan:

```text
exec /usr/local/bin/entrypoint.sh: no such file or directory
```

File entrypoint ada di image, tetapi tersimpan dengan akhiran baris Windows (CRLF). Pada Linux, karakter carriage return pada baris shebang membuat interpreter `#!/bin/sh` tidak dikenali dengan benar.

## Perubahan yang dilakukan

- `docker/entrypoint.sh`: mengubah akhiran baris file dari CRLF menjadi LF. Isi logika script tetap sama; shebang yang benar adalah `#!/bin/sh`.
- `Dockerfile`: menambahkan normalisasi akhiran baris dengan `sed -i 's/\r$//'` setelah menyalin script ke `/usr/local/bin/entrypoint.sh`, lalu tetap mengatur izin eksekusi dengan `chmod +x`.

## Verifikasi

- Image `app` berhasil dibangun ulang.
- Container `app` berhasil dibuat ulang dan berjalan, serta log menunjukkan PHP-FPM siap menerima koneksi.
- Perintah `docker compose exec app php artisan migrate:fresh --seed` berhasil menjalankan migrasi dan seeder.

> Perhatian: `migrate:fresh` menghapus seluruh tabel sebelum menjalankan migrasi ulang dan seeder.