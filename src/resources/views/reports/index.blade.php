<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="page-title">Laporan</h1>
            <p class="page-subtitle mb-0">Ringkasan dan grafik transaksi terverifikasi per periode</p>
        </div>
    </x-slot>

    <x-filter-bar id="reportFilter" action="{{ route('reports.index') }}">
        <div class="col-12 col-sm-6 col-lg-4">
            <label for="reportDateFrom" class="form-label">Dari tanggal</label>
            <input
                type="date"
                id="reportDateFrom"
                name="date_from"
                value="{{ $start->toDateString() }}"
                class="form-control @error('date_from') is-invalid @enderror"
            >
            @error('date_from')
                <div class="invalid-feedback" role="alert">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-12 col-sm-6 col-lg-4">
            <label for="reportDateTo" class="form-label">Sampai tanggal</label>
            <input
                type="date"
                id="reportDateTo"
                name="date_to"
                value="{{ $end->toDateString() }}"
                class="form-control @error('date_to') is-invalid @enderror"
            >
            @error('date_to')
                <div class="invalid-feedback" role="alert">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-12 col-lg-4 d-flex flex-wrap justify-content-lg-end align-items-end gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1 flex-lg-grow-0">
                <i class="bi bi-funnel me-1" aria-hidden="true"></i> Tampilkan
            </button>
            <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary flex-grow-1 flex-lg-grow-0">Reset</a>
        </div>

        <div class="col-12 d-flex flex-wrap align-items-center gap-2 pt-2 border-top">
            <span class="small text-body-secondary me-1">
                <i class="bi bi-download me-1" aria-hidden="true"></i>Ekspor periode ini:
            </span>
            <a
                href="{{ route('reports.export', ['format' => 'csv', 'date_from' => $start->toDateString(), 'date_to' => $end->toDateString()]) }}"
                class="btn btn-outline-secondary btn-sm"
            >
                <i class="bi bi-filetype-csv me-1" aria-hidden="true"></i> CSV
            </a>
            <a
                href="{{ route('reports.export', ['format' => 'pdf', 'date_from' => $start->toDateString(), 'date_to' => $end->toDateString()]) }}"
                class="btn btn-outline-secondary btn-sm"
            >
                <i class="bi bi-filetype-pdf me-1" aria-hidden="true"></i> PDF
            </a>
        </div>
    </x-filter-bar>

    <div class="row g-3">
        <div class="col-12 col-md-4">
            <x-kpi-card
                label="Total Pemasukan"
                :value="'+ '.\App\Support\Formatters::rupiah($income)"
                :hint="'Periode '.\App\Support\Formatters::date($start).' s.d. '.\App\Support\Formatters::date($end)"
                variant="success"
                icon="bi-arrow-down-left-circle"
            />
        </div>

        <div class="col-12 col-md-4">
            <x-kpi-card
                label="Total Pengeluaran"
                :value="'− '.\App\Support\Formatters::rupiah($expense)"
                hint="Hanya transaksi terverifikasi"
                variant="danger"
                icon="bi-arrow-up-right-circle"
            />
        </div>

        <div class="col-12 col-md-4">
            <x-kpi-card
                label="Saldo Akhir Periode"
                :value="\App\Support\Formatters::rupiah($endingBalance)"
                hint="Pemasukan dikurangi pengeluaran"
                variant="primary"
                icon="bi-wallet2"
                :negative="$endingBalance < 0"
            />
        </div>
    </div>

    @if (! $hasData)
        <div class="card mt-4">
            <x-empty-state
                icon="bi-inbox"
                title="Belum ada data pada periode ini"
                message="Tidak ada transaksi terverifikasi pada rentang tanggal yang dipilih. Ubah periode lalu tampilkan kembali."
            />
        </div>
    @else
        <div class="row g-3 mt-1">
            <div class="col-12 col-lg-8">
                <div class="card h-100">
                    <div class="card-header">
                        <h2 class="h5 fw-semibold mb-0">Pemasukan vs Pengeluaran per Bulan</h2>
                    </div>
                    <div class="card-body">
                        <div class="chart-frame">
                            <canvas
                                id="monthlyReportChart"
                                role="img"
                                aria-label="Grafik batang pemasukan dan pengeluaran per bulan pada periode terpilih"
                            ></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h2 class="h5 fw-semibold mb-0">Komposisi Pengeluaran</h2>
                    </div>
                    <div class="card-body">
                        @if (count($categoryChart['labels']) === 0)
                            <x-empty-state
                                icon="bi-pie-chart"
                                title="Belum ada pengeluaran"
                                message="Tidak ada pengeluaran terverifikasi pada periode ini."
                                class="py-4"
                            />
                        @else
                            <div class="chart-frame">
                                <canvas
                                    id="categoryReportChart"
                                    role="img"
                                    aria-label="Grafik donat komposisi pengeluaran per kategori"
                                ></canvas>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h2 class="h5 fw-semibold mb-0">Rincian Transaksi Terverifikasi</h2>
                <span class="small text-body-secondary">
                    Menampilkan {{ $transactions->firstItem() }}–{{ $transactions->lastItem() }} dari {{ $transactions->total() }} transaksi
                </span>
            </div>

            <x-table>
                <thead>
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Keterangan</th>
                        <th scope="col">Kategori</th>
                        <th scope="col" class="text-end">Nominal</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transactions as $transaction)
                        <tr>
                            <td class="text-nowrap tabular-nums">
                                {{ \App\Support\Formatters::date($transaction->transaction_date) }}
                            </td>
                            <td>
                                <a
                                    href="{{ route('transactions.show', $transaction) }}"
                                    class="fw-semibold link-body-emphasis text-decoration-none"
                                >
                                    {{ $transaction->description }}
                                </a>
                                <div class="small text-body-secondary">{{ $transaction->creator?->name ?? '—' }}</div>
                            </td>
                            <td>
                                <div>{{ $transaction->category?->name ?? '—' }}</div>
                                <x-category-type-badge :type="$transaction->type" class="mt-1" />
                            </td>
                            <td class="text-end tabular-nums fw-semibold {{ $transaction->type === \App\Models\Transaction::TYPE_PEMASUKAN ? 'text-success' : 'text-danger' }}">
                                {{ $transaction->type === \App\Models\Transaction::TYPE_PEMASUKAN ? '+' : '−' }}
                                {{ \App\Support\Formatters::rupiah($transaction->amount) }}
                            </td>
                            <td>
                                <x-status-badge :status="$transaction->status" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>

            @if ($transactions->hasPages())
                <div class="card-body border-top">
                    {{ $transactions->links() }}
                </div>
            @endif
        </div>
    @endif

@push('scripts')
<script>
(function () {
    'use strict';

    var monthlyData = @json($monthlyChart);
    var categoryData = @json($categoryChart);
    var palettes = {
        light: ['#3F7A1E', '#5E9E2E', '#4DA3E0', '#F5B83D', '#E5533D', '#6B7280'],
        dark: ['#8FD654', '#A7E86B', '#8FD0FF', '#FFD97A', '#FF9A8A', '#A7B3A5']
    };

    function paletteFor(dark) {
        return palettes[dark ? 'dark' : 'light'];
    }

    var rupiah = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
    });
    var compact = new Intl.NumberFormat('id-ID', {
        notation: 'compact',
        maximumFractionDigits: 1
    });

    function themeColors() {
        var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';

        return {
            dark: dark,
            text: dark ? '#A7B3A5' : '#6B7280',
            grid: dark ? 'rgba(234, 242, 228, 0.1)' : 'rgba(31, 42, 26, 0.08)',
            income: dark ? '#8FE39A' : '#2E7D32',
            expense: dark ? '#FF9A8A' : '#B3261E'
        };
    }

    function applyChartTheme(chart, colors) {
        if (!chart) {
            return;
        }

        if (chart.options.scales) {
            Object.keys(chart.options.scales).forEach(function (axis) {
                var scale = chart.options.scales[axis];

                // Jangan menetapkan ulang objek proxy Chart.js ke dirinya sendiri:
                // pola itu memicu rekursi tak terbatas pada setter opsi.
                if (scale.ticks) {
                    scale.ticks.color = colors.text;
                }

                if (scale.grid) {
                    scale.grid.color = colors.grid;
                }
            });
        }

        if (chart.options.plugins && chart.options.plugins.legend) {
            if (chart.options.plugins.legend.labels) {
                chart.options.plugins.legend.labels.color = colors.text;
            }
        }

        chart.update();
    }

    var colors = themeColors();
    var categoryFill = paletteFor(colors.dark);

    var monthlyCanvas = document.getElementById('monthlyReportChart');
    var monthlyChart = null;

    if (monthlyCanvas) {
        monthlyChart = new Chart(monthlyCanvas, {
            type: 'bar',
            data: {
                labels: monthlyData.labels,
                datasets: [
                    {
                        label: 'Pemasukan',
                        data: monthlyData.income,
                        backgroundColor: colors.income,
                        borderRadius: 6,
                        maxBarThickness: 42
                    },
                    {
                        label: 'Pengeluaran',
                        data: monthlyData.expense,
                        backgroundColor: colors.expense,
                        borderRadius: 6,
                        maxBarThickness: 42
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: {
                        ticks: { color: colors.text },
                        grid: { color: colors.grid, display: false }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: colors.text,
                            callback: function (value) {
                                return 'Rp ' + compact.format(value);
                            }
                        },
                        grid: { color: colors.grid }
                    }
                },
                plugins: {
                    legend: {
                        labels: { color: colors.text, usePointStyle: true, boxWidth: 10 }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return context.dataset.label + ': ' + rupiah.format(context.parsed.y);
                            }
                        }
                    }
                }
            }
        });
    }

    var categoryCanvas = document.getElementById('categoryReportChart');
    var categoryChart = null;

    if (categoryCanvas) {
        categoryChart = new Chart(categoryCanvas, {
            type: 'doughnut',
            data: {
                labels: categoryData.labels,
                datasets: [{
                    data: categoryData.totals,
                    backgroundColor: categoryData.labels.map(function (_, index) {
                        return categoryFill[index % categoryFill.length];
                    }),
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: colors.text, usePointStyle: true, boxWidth: 10 }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return context.label + ': ' + rupiah.format(context.parsed);
                            }
                        }
                    }
                }
            }
        });
    }

    document.addEventListener('themeChanged', function () {
        var next = themeColors();

        if (monthlyChart) {
            monthlyChart.data.datasets[0].backgroundColor = next.income;
            monthlyChart.data.datasets[1].backgroundColor = next.expense;
            applyChartTheme(monthlyChart, next);
        }

        if (categoryChart) {
            var donut = paletteFor(next.dark);

            categoryChart.data.datasets[0].backgroundColor = categoryData.labels.map(function (_, index) {
                return donut[index % donut.length];
            });
            applyChartTheme(categoryChart, next);
        }
    });
})();
</script>
@endpush
</x-app-layout>
