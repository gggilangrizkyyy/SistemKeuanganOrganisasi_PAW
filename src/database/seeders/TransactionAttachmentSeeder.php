<?php

namespace Database\Seeders;

use App\Models\Transaction;
use App\Models\TransactionAttachment;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class TransactionAttachmentSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $bendahara = User::query()->where('email', config('seed.bendahara.email'))->firstOrFail();
        $ketua = User::query()->where('email', config('seed.ketua.email'))->firstOrFail();

        $iuran = Transaction::query()
            ->where('description', 'Iuran Anggota')
            ->whereDate('transaction_date', '2026-10-02')
            ->firstOrFail();

        $sponsor = Transaction::query()
            ->where('description', 'Sponsor')
            ->whereDate('transaction_date', '2026-10-05')
            ->firstOrFail();

        $this->attach($iuran, $bendahara, 'Iuran Anggota - 2026-10-02.pdf', 'seed-iuran-anggota.pdf');
        $this->attach($sponsor, $ketua, 'Sponsor - 2026-10-05.pdf', 'seed-sponsor.pdf');
    }

    /**
     * Tulis berkas contoh ke disk privat agar pratinjau/unduh seed tidak 404.
     */
    private function attach(Transaction $transaction, User $uploader, string $originalName, string $storedName): void
    {
        $path = "attachments/{$transaction->id}/{$storedName}";
        $disk = Storage::disk('private');

        $disk->put($path, File::get(database_path('seeders/fixtures/bukti-contoh.pdf')));

        // Seeder biasanya dijalankan sebagai root; pastikan php-fpm (www-data)
        // tetap dapat membaca berkas pada volume privat.
        @chmod($disk->path($path), 0644);
        @chmod(dirname($disk->path($path)), 0755);

        TransactionAttachment::query()->updateOrCreate(
            ['transaction_id' => $transaction->id, 'original_name' => $originalName],
            [
                'stored_name' => $storedName,
                'mime_type' => 'application/pdf',
                'size_bytes' => $disk->size($path),
                'uploaded_by' => $uploader->id,
            ],
        );
    }
}
