<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head', ['title' => 'Terlalu Banyak Percobaan — Kas HIMATIF'])
</head>
<body>
    <div class="auth-theme">
        <x-theme-switcher />
    </div>

    <div class="auth-shell">
        <div class="auth-card">
            <div class="text-center mb-4">
                <x-monogram :size="52" class="mb-3" />
                <h1 class="h4 fw-bold mb-1">Sistem Keuangan HIMATIF</h1>
            </div>

            <div class="card">
                <div class="card-body p-4 p-sm-5 text-center" role="alert" aria-live="assertive">
                    <i class="bi bi-shield-exclamation text-warning" style="font-size: 2.5rem;" aria-hidden="true"></i>
                    <h2 class="h5 fw-semibold mt-3 mb-2">Terlalu banyak percobaan masuk</h2>
                    <p class="text-body-secondary mb-4">
                        {{ $exception?->getMessage() ?: 'Silakan tunggu sebentar sebelum mencoba lagi.' }}
                    </p>
                    <a href="{{ route('login') }}" class="btn btn-primary">
                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Kembali ke halaman masuk
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/app-theme.js') }}"></script>
</body>
</html>
