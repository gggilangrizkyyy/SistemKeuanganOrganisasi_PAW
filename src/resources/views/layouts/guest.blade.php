@props(['title' => 'Masuk — Kas HIMATIF'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head', ['title' => $title])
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
                <p class="text-body-secondary small mb-0">Masuk untuk mengelola kas organisasi</p>
            </div>

            <div class="card">
                <div class="card-body p-4 p-sm-5">
                    @if (session('status'))
                        <div class="alert alert-success" role="status">{{ session('status') }}</div>
                    @endif

                    {{ $slot }}
                </div>
            </div>

            <p class="text-center text-body-secondary small mt-4 mb-0">
                Akun dibuat oleh pengurus · tidak ada registrasi publik
            </p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/app-theme.js') }}"></script>
</body>
</html>
