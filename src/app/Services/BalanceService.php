<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Carbon;

/**
 * Sumber tunggal angka saldo dan ringkasan dashboard (BR-04, FR-06).
 * Hanya transaksi terverifikasi yang dihitung; soft delete otomatis
 * dikecualikan oleh scope SoftDeletes pada model Transaction.
 */
class BalanceService
{
    /**
     * Saldo kas: Σ pemasukan terverifikasi − Σ pengeluaran terverifikasi.
     */
    public function balance(): float
    {
        return Transaction::balance();
    }

    /**
     * Total pemasukan terverifikasi pada bulan berjalan.
     */
    public function incomeThisMonth(): float
    {
        return $this->sumThisMonth(Transaction::TYPE_PEMASUKAN);
    }

    /**
     * Total pengeluaran terverifikasi pada bulan berjalan.
     */
    public function expenseThisMonth(): float
    {
        return $this->sumThisMonth(Transaction::TYPE_PENGELUARAN);
    }

    /**
     * Jumlah transaksi yang menunggu keputusan Ketua/Pengawas.
     */
    public function pendingCount(): int
    {
        return Transaction::query()->pending()->count();
    }

    /**
     * Jumlah transaksi draft/ditolak yang perlu ditindaklanjuti Bendahara.
     */
    public function needsActionCount(): int
    {
        return Transaction::query()
            ->whereIn('status', [Transaction::STATUS_DRAFT, Transaction::STATUS_DITOLAK])
            ->count();
    }

    private function sumThisMonth(string $type): float
    {
        return (float) Transaction::query()
            ->verified()
            ->ofType($type)
            ->byPeriod(Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth())
            ->sum('amount');
    }
}
