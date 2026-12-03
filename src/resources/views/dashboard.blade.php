<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="page-title">Dashboard</h1>
            <p class="page-subtitle">Ringkasan kondisi kas organisasi</p>
        </div>
    </x-slot>

    <div class="row g-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card kpi-card kpi-card--primary">
                <div class="card-body">
                    <p class="kpi-card__label">Saldo Kas Terverifikasi</p>
                    <p class="kpi-card__value tabular-nums">Rp 0</p>
                    <p class="kpi-card__hint">Perhitungan otomatis aktif pada F9</p>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card kpi-card kpi-card--success">
                <div class="card-body">
                    <p class="kpi-card__label">Pemasukan Bulan Ini</p>
                    <p class="kpi-card__value tabular-nums">—</p>
                    <p class="kpi-card__hint">Transaksi terverifikasi</p>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card kpi-card kpi-card--danger">
                <div class="card-body">
                    <p class="kpi-card__label">Pengeluaran Bulan Ini</p>
                    <p class="kpi-card__value tabular-nums">—</p>
                    <p class="kpi-card__hint">Transaksi terverifikasi</p>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card kpi-card kpi-card--warning">
                <div class="card-body">
                    <p class="kpi-card__label">Menunggu Verifikasi</p>
                    <p class="kpi-card__value tabular-nums">—</p>
                    <p class="kpi-card__hint">Antrean Ketua/Pengawas</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-body p-4">
            <h2 class="h5 fw-semibold mb-2">Selamat datang, {{ auth()->user()->name }}</h2>
            <p class="text-body-secondary mb-3">
                Fondasi aplikasi (F1) sudah aktif: autentikasi Breeze, layout Bootstrap 5,
                tema terang/gelap/otomatis, dan halaman login responsif.
            </p>
            <p class="small text-body-secondary mb-0">
                Kartu ringkasan, grafik, dan daftar transaksi terbaru akan diisi pada fase F9–F10.
            </p>
        </div>
    </div>
</x-app-layout>
