<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="page-title">Profil &amp; Keamanan</h1>
            <p class="page-subtitle mb-0">Perbarui data akun dan ganti password Anda</p>
        </div>
    </x-slot>

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <div class="card h-100">
                <div class="card-header">
                    <h2 class="h5 fw-semibold mb-0">Data Akun</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.update') }}" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="name" class="form-label">Nama lengkap</label>
                            <input
                                id="name"
                                type="text"
                                name="name"
                                value="{{ old('name', $user->name) }}"
                                class="form-control @error('name') is-invalid @enderror"
                                maxlength="100"
                                required
                                autocomplete="name"
                            >
                            @error('name')
                                <div class="invalid-feedback" role="alert" aria-live="polite">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                value="{{ old('email', $user->email) }}"
                                class="form-control @error('email') is-invalid @enderror"
                                maxlength="150"
                                required
                                autocomplete="email"
                            >
                            <div class="form-text">
                                Email ini dipakai untuk masuk ke aplikasi.
                            </div>
                            @error('email')
                                <div class="invalid-feedback" role="alert" aria-live="polite">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check2 me-1" aria-hidden="true"></i> Simpan Profil
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3">
                        <span class="app-monogram" aria-hidden="true">
                            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}
                        </span>
                        <div>
                            <div class="fw-semibold">{{ $user->name }}</div>
                            <div class="small text-body-secondary">{{ $user->email }}</div>
                            @if ($user->role?->display_name)
                                <span class="badge text-bg-secondary mt-2">{{ $user->role->display_name }}</span>
                            @endif
                        </div>
                    </div>

                    <dl class="row small mt-3 mb-0">
                        <dt class="col-5 text-body-secondary fw-normal">Terdaftar sejak</dt>
                        <dd class="col-7 mb-0">{{ \App\Support\Formatters::date($user->created_at) }}</dd>
                    </dl>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="h5 fw-semibold mb-0">Ganti Password</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.password') }}" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="current_password" class="form-label">Password saat ini</label>
                            <input
                                id="current_password"
                                type="password"
                                name="current_password"
                                class="form-control @error('current_password') is-invalid @enderror"
                                required
                                autocomplete="current-password"
                            >
                            @error('current_password')
                                <div class="invalid-feedback" role="alert" aria-live="polite">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password baru</label>
                            <input
                                id="password"
                                type="password"
                                name="password"
                                class="form-control @error('password') is-invalid @enderror"
                                minlength="8"
                                required
                                autocomplete="new-password"
                                aria-describedby="passwordHelp"
                            >
                            <div id="passwordHelp" class="form-text">Minimal 8 karakter.</div>
                            @error('password')
                                <div class="invalid-feedback" role="alert" aria-live="polite">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label">Konfirmasi password baru</label>
                            <input
                                id="password_confirmation"
                                type="password"
                                name="password_confirmation"
                                class="form-control"
                                minlength="8"
                                required
                                autocomplete="new-password"
                            >
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-shield-lock me-1" aria-hidden="true"></i> Ubah Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
