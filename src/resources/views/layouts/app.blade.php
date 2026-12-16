<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head', ['title' => $title ?? null])
</head>
<body>
    <a href="#main-content" class="visually-hidden-focusable position-absolute top-0 start-0 m-2 btn btn-primary btn-sm">
        Lewati ke konten utama
    </a>

    <nav class="navbar navbar-expand-lg app-navbar sticky-top">
        <div class="container-xxl">
            <a class="navbar-brand" href="{{ route('dashboard') }}" aria-label="YAKUSA — Yakin Kas Selalu Aman">
                <x-monogram />
                <span>YAKUSA</span>
            </a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNav"
                aria-controls="mainNav"
                aria-expanded="false"
                aria-label="Buka menu navigasi"
            >
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-lg-1">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                            <i class="bi bi-speedometer2 me-1" aria-hidden="true"></i> Dashboard
                        </a>
                    </li>

                    {{-- Kategori dan transaksi dapat dilihat kedua role (matriks 5.3). --}}
                    @if (Route::has('transactions.index'))
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('transactions.*') ? 'active' : '' }}" href="{{ route('transactions.index') }}">
                                <i class="bi bi-receipt me-1" aria-hidden="true"></i> Transaksi
                            </a>
                        </li>
                    @endif

                    @if (Route::has('categories.index'))
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}" href="{{ route('categories.index') }}">
                                <i class="bi bi-tags me-1" aria-hidden="true"></i> Kategori
                            </a>
                        </li>
                    @endif

                    @if (Route::has('reports.index'))
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">
                                <i class="bi bi-bar-chart-line me-1" aria-hidden="true"></i> Laporan
                            </a>
                        </li>
                    @endif

                    @if (auth()->user()?->isKetuaPengawas())
                        @if (Route::has('verifications.index'))
                            <li class="nav-item">
                                <a
                                    class="nav-link d-flex align-items-center gap-2 {{ request()->routeIs('verifications.*') ? 'active' : '' }}"
                                    href="{{ route('verifications.index') }}"
                                    @if (($pendingVerificationCount ?? 0) > 0) aria-label="Verifikasi, {{ $pendingVerificationCount }} transaksi menunggu" @endif
                                >
                                    <span><i class="bi bi-check2-square me-1" aria-hidden="true"></i> Verifikasi</span>
                                    @if (($pendingVerificationCount ?? 0) > 0)
                                        <span class="badge rounded-pill badge-queue tabular-nums">{{ $pendingVerificationCount }}</span>
                                    @endif
                                </a>
                            </li>
                        @endif

                        @if (Route::has('audit-logs.index'))
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}" href="{{ route('audit-logs.index') }}">
                                    <i class="bi bi-clock-history me-1" aria-hidden="true"></i> Jejak Audit
                                </a>
                            </li>
                        @endif
                    @endif
                </ul>

                <div class="d-flex align-items-center gap-2 py-2 py-lg-0">
                    <x-theme-switcher />

                    <div class="dropdown">
                        <button
                            class="btn btn-outline-secondary btn-sm dropdown-toggle d-inline-flex align-items-center gap-2"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            aria-label="Menu pengguna {{ auth()->user()?->name ?? 'Pengguna' }}"
                        >
                            <i class="bi bi-person-circle" aria-hidden="true"></i>
                            <span class="d-none d-md-inline">{{ auth()->user()?->name ?? 'Pengguna' }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li class="px-3 py-2">
                                <div class="fw-semibold">{{ auth()->user()?->name }}</div>
                                <div class="small text-body-secondary">{{ auth()->user()?->email }}</div>
                                @if (auth()->user()?->role?->display_name)
                                    <span class="badge text-bg-secondary mt-2">{{ auth()->user()->role->display_name }}</span>
                                @endif
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a href="{{ route('profile.edit') }}" class="dropdown-item d-flex align-items-center gap-2">
                                    <i class="bi bi-person-gear" aria-hidden="true"></i> Profil &amp; Keamanan
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item d-flex align-items-center gap-2">
                                        <i class="bi bi-box-arrow-right" aria-hidden="true"></i> Keluar
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <main id="main-content" class="container-xxl py-4" tabindex="-1">
        @isset($header)
            <div class="page-header">
                {{ $header }}
            </div>
        @endisset

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif

        {{ $slot }}
    </main>

    <footer class="container-xxl py-4 text-center small text-body-secondary">
        YAKUSA · Yakin Kas Selalu Aman · {{ date('Y') }}
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="{{ asset('js/app-theme.js') }}"></script>
    <script src="{{ asset('js/app-ui.js') }}"></script>
    @stack('scripts')
</body>
</html>
