<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Support\Formatters;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const MONTH_LABELS = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];

    /**
     * Laporan periode: ringkasan, grafik, dan rincian transaksi terverifikasi.
     */
    public function index(Request $request): View
    {
        [$start, $end] = $this->period($request);

        $verifiedInPeriod = Transaction::query()->verified()->byPeriod($start, $end);

        $income = (float) (clone $verifiedInPeriod)->ofType(Transaction::TYPE_PEMASUKAN)->sum('amount');
        $expense = (float) (clone $verifiedInPeriod)->ofType(Transaction::TYPE_PENGELUARAN)->sum('amount');

        $transactions = (clone $verifiedInPeriod)
            ->with(['category', 'creator'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $hasData = (clone $verifiedInPeriod)->exists();

        return view('reports.index', [
            'start' => $start,
            'end' => $end,
            'income' => $income,
            'expense' => $expense,
            'endingBalance' => $income - $expense,
            'transactions' => $transactions,
            'hasData' => $hasData,
            'monthlyChart' => $hasData ? $this->monthlyChart($start, $end) : ['labels' => [], 'income' => [], 'expense' => []],
            'categoryChart' => $hasData ? $this->categoryChart($start, $end) : ['labels' => [], 'totals' => []],
        ]);
    }

    /**
     * Ekspor laporan periode terpilih ke CSV atau PDF (FR-12).
     */
    public function export(Request $request): StreamedResponse|Response
    {
        $request->validate([
            'format' => ['required', 'in:csv,pdf'],
        ], [
            'format.required' => 'Format ekspor wajib dipilih.',
            'format.in' => 'Format ekspor harus CSV atau PDF.',
        ]);

        [$start, $end] = $this->period($request);

        $transactions = Transaction::query()
            ->verified()
            ->byPeriod($start, $end)
            ->with(['category', 'creator'])
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $income = (float) $transactions
            ->where('type', Transaction::TYPE_PEMASUKAN)
            ->sum('amount');
        $expense = (float) $transactions
            ->where('type', Transaction::TYPE_PENGELUARAN)
            ->sum('amount');

        $data = [
            'start' => $start,
            'end' => $end,
            'income' => $income,
            'expense' => $expense,
            'endingBalance' => $income - $expense,
            'transactions' => $transactions,
            'generatedAt' => now(),
        ];

        $basename = 'laporan-'.$start->format('Y-m-d').'_sd_'.$end->format('Y-m-d');

        if ($request->string('format')->toString() === 'csv') {
            return $this->exportCsv($data, $basename.'.csv');
        }

        return Pdf::loadView('reports.pdf', $data)
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->download($basename.'.pdf');
    }

    /**
     * Validasi rentang tanggal dan kembalikan batas periode (inklusif).
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function period(Request $request): array
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ], [
            'date_from.date' => 'Format tanggal awal tidak valid.',
            'date_to.date' => 'Format tanggal akhir tidak valid.',
            'date_to.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        ]);

        return [
            Carbon::parse($validated['date_from'] ?? now()->startOfMonth())->startOfDay(),
            Carbon::parse($validated['date_to'] ?? now()->endOfMonth())->startOfDay(),
        ];
    }

    /**
     * @param  array{start: Carbon, end: Carbon, income: float, expense: float, endingBalance: float, transactions: Collection<int, Transaction>, generatedAt: Carbon}  $data
     */
    private function exportCsv(array $data, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($data): void {
            $out = fopen('php://output', 'w');

            // BOM agar Excel membaca karakter Indonesia dengan benar.
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Laporan Keuangan Kas HIMATIF'], ',', '"', '');
            fputcsv($out, ['Periode', Formatters::date($data['start']).' s.d. '.Formatters::date($data['end'])], ',', '"', '');
            fputcsv($out, ['Total Pemasukan (Rp)', $this->csvNumber($data['income'])], ',', '"', '');
            fputcsv($out, ['Total Pengeluaran (Rp)', $this->csvNumber($data['expense'])], ',', '"', '');
            fputcsv($out, ['Saldo Akhir Periode (Rp)', $this->csvNumber($data['endingBalance'])], ',', '"', '');
            fputcsv($out, ['Dicetak pada', Formatters::dateTime($data['generatedAt'])], ',', '"', '');
            fputcsv($out, [], ',', '"', '');

            fputcsv($out, ['Tanggal', 'Keterangan', 'Kategori', 'Jenis', 'Nominal (Rp)', 'Status', 'Dicatat oleh'], ',', '"', '');

            foreach ($data['transactions'] as $transaction) {
                fputcsv($out, [
                    Formatters::date($transaction->transaction_date),
                    $this->csvText($transaction->description),
                    $this->csvText($transaction->category?->name ?? '-'),
                    $transaction->type,
                    $this->csvNumber((float) $transaction->amount),
                    $transaction->status,
                    $this->csvText($transaction->creator?->name ?? '-'),
                ], ',', '"', '');
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Cegah formula injection saat CSV dibuka di aplikasi spreadsheet.
     */
    private function csvText(?string $value): string
    {
        $value = $value ?? '';

        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }

    private function csvNumber(float $value): string
    {
        return number_format($value, 2, '.', '');
    }

    /**
     * Pemasukan vs pengeluaran per bulan dalam periode (maks. 12 bulan terakhir).
     *
     * @return array{labels: list<string>, income: list<float>, expense: list<float>}
     */
    private function monthlyChart(Carbon $start, Carbon $end): array
    {
        $chartStart = $start->copy()->startOfMonth();
        $chartEnd = $end->copy()->endOfMonth();

        // Batasi jumlah batang agar tetap terbaca (maks. 12 bulan).
        $monthCount = $chartStart->diffInMonths($chartEnd->copy()->startOfMonth()) + 1;

        if ($monthCount > 12) {
            $chartStart = $chartEnd->copy()->subMonths(11)->startOfMonth();
        }

        $months = [];

        for ($cursor = $chartStart->copy(); $cursor->lte($chartEnd); $cursor->addMonthNoOverflow()) {
            $key = $cursor->format('Y-m');
            $months[$key] = [
                'label' => self::MONTH_LABELS[(int) $cursor->month].' '.$cursor->year,
                'income' => 0.0,
                'expense' => 0.0,
            ];
        }

        $rows = Transaction::query()
            ->verified()
            ->byPeriod($chartStart, $chartEnd)
            ->get(['type', 'amount', 'transaction_date']);

        foreach ($rows as $row) {
            $key = $row->transaction_date->format('Y-m');

            if (! isset($months[$key])) {
                continue;
            }

            $target = $row->type === Transaction::TYPE_PEMASUKAN ? 'income' : 'expense';
            $months[$key][$target] += (float) $row->amount;
        }

        return [
            'labels' => array_column($months, 'label'),
            'income' => array_map(fn (array $month): float => $month['income'], array_values($months)),
            'expense' => array_map(fn (array $month): float => $month['expense'], array_values($months)),
        ];
    }

    /**
     * Komposisi pengeluaran terverifikasi per kategori pada periode.
     *
     * @return array{labels: list<string>, totals: list<float>}
     */
    private function categoryChart(Carbon $start, Carbon $end): array
    {
        $rows = Transaction::query()
            ->verified()
            ->ofType(Transaction::TYPE_PENGELUARAN)
            ->byPeriod($start, $end)
            ->with('category:id,name')
            ->get(['category_id', 'amount']);

        $grouped = $rows
            ->groupBy('category_id')
            ->map(fn ($group): array => [
                'label' => $group->first()->category?->name ?? 'Tanpa kategori',
                'total' => (float) $group->sum('amount'),
            ])
            ->sortByDesc('total')
            ->values();

        return [
            'labels' => $grouped->pluck('label')->all(),
            'totals' => $grouped->pluck('total')->all(),
        ];
    }
}
