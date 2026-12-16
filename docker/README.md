# `docker/` — Konfigurasi Deployment

**Status:** disiapkan pada F0, diisi pada **F1** (lokal) dan **F15** (produksi).

Rencana isi:

| Berkas          | Fungsi                                                  | Fase   |
| --------------- | ------------------------------------------------------- | ------ |
| `Caddyfile`     | Reverse proxy + HTTPS otomatis, `php_fastcgi app:9000`  | F1/F15 |
| `entrypoint.sh` | Buat folder storage, `chown www-data`, jalankan migrasi | F1     |

Catatan: service `db` tidak boleh memiliki `ports:` agar PostgreSQL tidak terbuka ke internet (DEP-09).
