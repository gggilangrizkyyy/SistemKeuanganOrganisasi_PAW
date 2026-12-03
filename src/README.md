# `src/` — Aplikasi Laravel

Folder ini disediakan untuk aplikasi Laravel sesuai struktur minimum tugas (PRD 13.3).

**Status:** kosong pada F0. Diisi pada **F1** dengan:

```bash
# Composer create-project membutuhkan folder tujuan yang kosong
rm src/README.md            # PowerShell: Remove-Item src/README.md
composer create-project laravel/laravel src
cd src && composer require laravel/breeze --dev
php artisan breeze:install blade
```

Setelah di-scaffold, `.gitignore` Laravel bawaan di `src/.gitignore` tetap dipakai; aturan tambahan ada di `.gitignore` akar repository.
