<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadAttachmentRequest;
use App\Models\Transaction;
use App\Models\TransactionAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    /**
     * Unggah bukti untuk transaksi.
     * Hanya Bendahara pada transaksi draft/ditolak (Policy: upload).
     */
    public function store(UploadAttachmentRequest $request, Transaction $transaction): RedirectResponse
    {
        $file = $request->file('file');
        $originalName = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = $file->getMimeType();
        $size = $file->getSize();

        // Nama di disk: UUID + ekstensi asli
        $storedName = Str::uuid()->toString().'.'.$extension;

        // Simpan ke disk privat
        $path = $file->storeAs(
            "attachments/{$transaction->id}",
            $storedName,
            'private',
        );

        // Bersihkan nama asli & batasi 150 karakter
        $cleanOriginal = $this->sanitizeFileName($originalName);

        TransactionAttachment::query()->create([
            'transaction_id' => $transaction->id,
            'original_name' => $cleanOriginal,
            'stored_name' => $storedName,
            'mime_type' => $mimeType,
            'size_bytes' => $size,
            'uploaded_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Bukti berhasil diunggah.');
    }

    /**
     * Unduh / pratinjau bukti.
     * Kedua role yang login (Policy: viewAttachment).
     */
    public function show(TransactionAttachment $attachment): StreamedResponse
    {
        $this->authorize('viewAttachment', $attachment->transaction);

        $disk = Storage::disk('private');
        $path = "attachments/{$attachment->transaction_id}/{$attachment->stored_name}";

        if (! $disk->exists($path)) {
            abort(404, 'Berkas tidak ditemukan.');
        }

        return $disk->download($path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
            'Content-Disposition' => $this->contentDisposition($attachment),
        ]);
    }

    /**
     * Hapus bukti.
     * Hanya Bendahara pada draft/ditolak (Policy: upload).
     */
    public function destroy(TransactionAttachment $attachment): RedirectResponse
    {
        $this->authorize('upload', $attachment->transaction);

        $disk = Storage::disk('private');
        $path = "attachments/{$attachment->transaction_id}/{$attachment->stored_name}";

        if ($disk->exists($path)) {
            $disk->delete($path);
        }

        $attachment->delete();

        return back()->with('status', 'Bukti berhasil dihapus.');
    }

    /**
     * Bersihkan nama file: hapus karakter berbahaya, batasi 150 karakter.
     */
    private function sanitizeFileName(string $name): string
    {
        // Hapus path traversal
        $name = basename($name);

        // Hanya alfanumerik, titik, strip, underscore, spasi
        $name = preg_replace('/[^a-zA-Z0-9._\-\s]/', '', $name);

        // Normalisasi spasi
        $name = preg_replace('/\s+/', ' ', $name);

        // Batasi panjang
        if (mb_strlen($name) > 150) {
            $ext = pathinfo($name, PATHINFO_EXTENSION);
            $base = pathinfo($name, PATHINFO_FILENAME);
            $name = mb_substr($base, 0, 150 - mb_strlen($ext) - 1).'.'.$ext;
        }

        return $name !== '' ? $name : 'bukti';
    }

    /**
     * Content-Disposition: inline untuk gambar/PDF (pratinjau), attachment untuk yang lain.
     */
    private function contentDisposition(TransactionAttachment $attachment): string
    {
        $inlineTypes = ['image/jpeg', 'image/png', 'application/pdf'];
        $disposition = in_array($attachment->mime_type, $inlineTypes, true) ? 'inline' : 'attachment';

        // RFC 5987 encoding untuk nama file non-ASCII
        $encoded = rawurlencode($attachment->original_name);

        return "{$disposition}; filename*=UTF-8''{$encoded}";
    }
}
