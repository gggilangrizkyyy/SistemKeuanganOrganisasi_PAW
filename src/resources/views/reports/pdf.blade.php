<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Keuangan Kas HIMATIF</title>
    <style>
        @page {
            margin: 24mm 16mm 22mm 16mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #1f2a1a;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10px;
            line-height: 1.45;
        }

        h1,
        h2,
        p {
            margin: 0;
        }

        .brand {
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #3f7a1e;
        }

        h1 {
            margin-top: 2px;
            font-size: 18px;
            color: #16300c;
        }

        .period {
            margin-top: 4px;
            color: #4b5563;
        }

        .meta {
            margin-top: 10px;
            padding: 8px 10px;
            border-left: 3px solid #5e9e2e;
            background: #f3f8ee;
            color: #334155;
        }

        .summary {
            width: 100%;
            margin: 14px 0 16px;
            border-collapse: collapse;
        }

        .summary td {
            width: 33.33%;
            padding: 9px 10px;
            border: 1px solid #d7e3cd;
            background: #fbfdf9;
            vertical-align: top;
        }

        .summary .label {
            display: block;
            font-size: 9px;
            color: #5b6b53;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .summary .value {
            display: block;
            margin-top: 2px;
            font-size: 13px;
            font-weight: bold;
        }

        .income {
            color: #2b7530;
        }

        .expense {
            color: #b3261e;
        }

        .balance {
            color: #3f7a1e;
        }

        h2 {
            margin-bottom: 6px;
            font-size: 12px;
            color: #16300c;
        }

        table.detail {
            width: 100%;
            border-collapse: collapse;
        }

        .detail th {
            padding: 6px 7px;
            border: 1px solid #c9d8bd;
            background: #e6f0dd;
            font-size: 9px;
            text-align: left;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .detail td {
            padding: 6px 7px;
            border: 1px solid #dde7d6;
            vertical-align: top;
        }

        .detail tbody tr:nth-child(even) td {
            background: #f8fbf5;
        }

        .detail tr {
            page-break-inside: avoid;
        }

        .numeric {
            text-align: right;
            white-space: nowrap;
        }

        .muted {
            color: #5b6b53;
            font-size: 9px;
        }

        .empty {
            padding: 18px;
            border: 1px dashed #c9d8bd;
            text-align: center;
            color: #5b6b53;
        }

        .footer {
            margin-top: 14px;
            padding-top: 6px;
            border-top: 1px solid #dde7d6;
            color: #5b6b53;
            font-size: 8.5px;
        }
    </style>
</head>
<body>
    @php
        $typeLabels = \App\Models\Transaction::typeLabels();
        $statusLabels = \App\Models\Transaction::statusLabels();
    @endphp

    <div class="brand">Kas HIMATIF</div>
    <h1>Laporan Keuangan Organisasi</h1>
    <p class="period">
        Periode {{ \App\Support\Formatters::date($start) }} s.d. {{ \App\Support\Formatters::date($end) }}
        &middot; hanya transaksi terverifikasi
    </p>

    <div class="meta">
        Dicetak pada {{ \App\Support\Formatters::dateTime($generatedAt) }}
        &middot; {{ $transactions->count() }} transaksi
    </div>

    <table class="summary">
        <tr>
            <td>
                <span class="label">Total Pemasukan</span>
                <span class="value income">{{ \App\Support\Formatters::rupiah($income) }}</span>
            </td>
            <td>
                <span class="label">Total Pengeluaran</span>
                <span class="value expense">{{ \App\Support\Formatters::rupiah($expense) }}</span>
            </td>
            <td>
                <span class="label">Saldo Akhir Periode</span>
                <span class="value balance">{{ \App\Support\Formatters::rupiah($endingBalance) }}</span>
            </td>
        </tr>
    </table>

    <h2>Rincian Transaksi</h2>

    @if ($transactions->isEmpty())
        <div class="empty">Tidak ada transaksi terverifikasi pada periode ini.</div>
    @else
        <table class="detail">
            <thead>
                <tr>
                    <th style="width: 7%;">No</th>
                    <th style="width: 14%;">Tanggal</th>
                    <th style="width: 31%;">Keterangan</th>
                    <th style="width: 17%;">Kategori</th>
                    <th style="width: 12%;">Jenis</th>
                    <th style="width: 19%;" class="numeric">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($transactions as $index => $transaction)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ \App\Support\Formatters::date($transaction->transaction_date) }}</td>
                        <td>
                            {{ $transaction->description }}
                            <div class="muted">
                                Dicatat oleh {{ $transaction->creator?->name ?? '-' }}
                                &middot; {{ $statusLabels[$transaction->status] ?? $transaction->status }}
                            </div>
                        </td>
                        <td>{{ $transaction->category?->name ?? '-' }}</td>
                        <td>{{ $typeLabels[$transaction->type] ?? $transaction->type }}</td>
                        <td class="numeric {{ $transaction->type === \App\Models\Transaction::TYPE_PEMASUKAN ? 'income' : 'expense' }}">
                            {{ $transaction->type === \App\Models\Transaction::TYPE_PEMASUKAN ? '+' : '-' }}
                            {{ \App\Support\Formatters::rupiah($transaction->amount) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        Dokumen dihasilkan otomatis oleh Sistem Keuangan Organisasi HIMATIF.
        Laporan hanya memuat transaksi berstatus terverifikasi pada periode terpilih.
    </div>
</body>
</html>
