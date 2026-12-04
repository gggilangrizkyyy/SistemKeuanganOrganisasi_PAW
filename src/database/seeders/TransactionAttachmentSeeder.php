<?php

namespace Database\Seeders;

use App\Models\TransactionAttachment;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TransactionAttachmentSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Transaction 1: Iuran Anggota (2.000.000, terverifikasi)
        TransactionAttachment::create([
            'transaction_id' => 1,
            'original_name' => 'Iuran Anggota - 2026-10-02.pdf',
            'stored_name' => 'uuid1_'.Str::uuid(),
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
            'uploaded_by' => 1, // bendahara
        ]);

        // Transaction 2: Sponsor (500.000, terverifikasi)
        TransactionAttachment::create([
            'transaction_id' => 2,
            'original_name' => 'Sponsor - 2026-10-05.pdf',
            'stored_name' => 'uuid2_'.Str::uuid(),
            'mime_type' => 'application/pdf',
            'size_bytes' => 2048,
            'uploaded_by' => 2, // ketua
        ]);
    }
}
