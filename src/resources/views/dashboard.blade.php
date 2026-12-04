<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="page-title">Dashboard</h1>
            <p class="page-subtitle">Ringkasan kondisi kas organisasi</p>
        </div>
    </x-slot>

    <div class="row g-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <x-kpi-card
                label="Saldo Kas Terverifikasi"
                :value="\App\Support\Formatters::rupiah(0)"
                hint="Perhitungan otomatis aktif pada F9"
                variant="primary"
                icon="bi-wallet2"
            />
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <x-kpi-card
                label="Pemasukan Bulan Ini"
                :value="\App\Support\Formatters::rupiah(null)"
                hint="Transaksi terverifikasi"
                variant="success"
                icon="bi-arrow-down-left-circle"
            />
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <x-kpi-card
                label="Pengeluaran Bulan Ini"
                :value="\App\Support\Formatters::rupiah(null)"
                hint="Transaksi terverifikasi"
                variant="danger"
                icon="bi-arrow-up-right-circle"
            />
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <x-kpi-card
                label="Status Antrean"
                value="—"
                :hint="auth()->user()->isKetuaPengawas() ? 'Menunggu verifikasi' : 'Draft & ditolak'"
                variant="warning"
                icon="bi-hourglass-split"
            />
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header d-flex align-items-center justify-content-between gap-2">
            <h2 class="h5 fw-semibold mb-0">Transaksi Terbaru</h2>
            <span class="small text-body-secondary">5 transaksi</span>
        </div>
        <x-empty-state
            icon="bi-inbox"
            title="Belum ada transaksi"
            message="Transaksi terbaru akan tampil di sini setelah modul transaksi aktif."
        />
    </div>

    <div class="card mt-3">
        <div class="card-body p-4">
            <h2 class="h5 fw-semibold mb-2">Selamat datang, {{ auth()->user()->name }}</h2>
            <p class="text-body-secondary mb-0">
                Layout, komponen status, kartu ringkasan, filter, dan formulir sudah siap dipakai
                pada modul kategori, transaksi, verifikasi, laporan, dan audit.
            </p>
        </div>
    </div>
</x-app-layout>
