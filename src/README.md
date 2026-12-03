# `src/` — Aplikasi Laravel

Aplikasi **Kas HIMATIF** (Sistem Keuangan Organisasi). Fondasi F1: Laravel 12 + Breeze (Blade) dengan layout **Bootstrap 5** dan aset CDN — tanpa Vite/Tailwind/npm (PRD A-05).

## Struktur penting

| Path | Isi |
| --- | --- |
| `app/Http/Controllers/Auth/` | Login & logout (registrasi publik dinonaktifkan, BR-13). |
| `routes/web.php` | Redirect `/` → `/dashboard`, route dashboard. |
| `routes/auth.php` | Hanya `login` (GET/POST) dan `logout`. |
| `resources/views/layouts/` | `app`, `guest`, dan partial `head` (anti-FOUC tema). |
| `resources/views/components/` | `monogram`, `theme-switcher`. |
| `public/css/app.css` | Design token & komponen dari `design.md`. |
| `public/js/app-theme.js` | Mode tema `light\|dark\|auto` + `localStorage`. |
| `lang/id/` | Pesan validasi & autentikasi Bahasa Indonesia. |

## Perintah (lewat Docker)

```bash
docker compose exec app php artisan migrate
docker compose exec app php artisan test
docker compose exec app ./vendor/bin/pint
```

Konfigurasi environment ada di `.env` (root) dan dibaca oleh Compose. Salin dari `.env.example` di akar repo sebelum menjalankan stack.
