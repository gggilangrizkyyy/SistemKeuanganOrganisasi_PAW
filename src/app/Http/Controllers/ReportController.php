<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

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
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ], [
            'date_from.date' => 'Format tanggal awal tidak valid.',
            'date_to.date' => 'Format tanggal akhir tidak valid.',
            'date_to.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        ]);

        $start = Carbon::parse($validated['date_from'] ?? now()->startOfMonth())->startOfDay();
        $end = Carbon::parse($validated['date_to'] ?? now()->endOfMonth())->startOfDay();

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
