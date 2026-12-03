# Deployment — VPS, Docker Compose, dan HTTPS

> **Status:** kerangka dari F0. Dilengkapi dan diverifikasi pada **F15**.
> Acuan: PRD 13.5, DEP-01…DEP-09, TC-D01…TC-D04.

## 1. Prasyarat

- [ ] VPS Linux (Ubuntu 22.04/24.04) dengan akses SSH dan user non-root bersudo.
- [ ] Domain/subdomain (mis. `keuangan.contoh.id`) yang DNS-nya sudah menunjuk ke IP VPS.
- [ ] Port 80 dan 443 terbuka di firewall; port 5432 **tertutup** dari internet.
- [ ] Docker Engine + Docker Compose plugin terpasang di VPS.

## 2. Ringkasan arsitektur

```
Browser → DNS → Caddy (:80/:443, HTTPS) → app (PHP-FPM + Laravel) → db (PostgreSQL)
                                              │                       │
                                         volume app_storage      volume pgdata
```

Hanya service `web` yang membuka port ke host. Service `db` tidak memiliki `ports:`.

## 3. Langkah deploy

> Akan diisi pada F15: clone, `.env` produksi, build, up, migrasi, cache, seeding akun awal.

1. Clone repository.
2. Salin `.env.example` → `.env`, isi `APP_KEY`, kredensial DB, password akun seed, dan `APP_DOMAIN`.
3. Set `APP_ENV=production`, `APP_DEBUG=false`.
4. `docker compose up -d --build`.
5. `docker compose exec app php artisan migrate --force`.
6. `php artisan config:cache route:cache view:cache`.
7. Verifikasi HTTPS, log, dan persistensi volume.

## 4. Checklist verifikasi

| ID | Pemeriksaan | Perintah / cara | Status |
| --- | --- | --- | --- |
| DEP-01 | Dockerfile, compose.yaml, .dockerignore ada | review repo | `[ ]` |
| DEP-02 | Container app & db running/healthy | `docker compose ps` | `[ ]` |
| DEP-03 | Volume persisten (DB & bukti) | `down` → `up -d`, data tetap | `[ ]` |
| DEP-04 | Restart policy | restart VPS | `[ ]` |
| DEP-05 | Secret hanya di `.env` server | review repo & `.env.example` | `[ ]` |
| DEP-06 | Log terbaca | `docker compose logs -f app` | `[ ]` |
| DEP-07 | Proses terdokumentasi | dokumen ini | `[ ]` |
| DEP-08 | HTTPS valid | buka `https://domain` | `[ ]` |
| DEP-09 | DB tidak terekspos | pindai port 5432 dari luar | `[ ]` |

## 5. Troubleshooting

| Gejala | Kemungkinan penyebab | Solusi |
| --- | --- | --- |
| Error 500 setelah up | Izin `storage/` / `bootstrap/cache` | jalankan entrypoint / `chown -R www-data:www-data` |
| Gagal terbit sertifikat | DNS belum menyebar atau port 80/443 tertutup | cek DNS, firewall, log Caddy |
| App tidak konek DB | `DB_HOST` bukan `db` atau db belum healthy | cek `depends_on` + healthcheck |
| Perubahan `.env` tidak terbaca | config ter-cache | `php artisan config:clear` lalu cache ulang |
