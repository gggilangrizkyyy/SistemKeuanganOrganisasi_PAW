<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\TransactionAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AttachmentManagementTest extends TestCase
{
    use RefreshDatabase;

    private function bendahara(): User
    {
        return User::factory()->bendahara()->create();
    }

    private function ketua(): User
    {
        return User::factory()->ketua()->create();
    }

    private function draftTransaction(): Transaction
    {
        return Transaction::factory()->create([
            'status' => Transaction::STATUS_DRAFT,
            'created_by' => $this->bendahara()->id,
        ]);
    }

    private function pdfFile(int $kb = 512): UploadedFile
    {
        return UploadedFile::fake()->create('bukti.pdf', $kb, 'application/pdf');
    }

    private function jpgFile(int $kb = 512, string $name = 'bukti.jpg'): UploadedFile
    {
        // JPEG SOI + JFIF header, cukup dikenali finfo sebagai image/jpeg.
        $header = hex2bin('FFD8FFE000104A46494600010100000100010000');
        $content = str_pad($header, $kb * 1024, "\0");
        $path = $this->createTempFile($content, $name);

        return new UploadedFile($path, $name, 'image/jpeg', UPLOAD_ERR_OK, true);
    }

    private function pngFile(int $kb = 512, string $name = 'bukti.png'): UploadedFile
    {
        // PNG 1x1 valid (IHDR lengkap) agar finfo mendeteksi image/png.
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );
        $content = str_pad($png, $kb * 1024, "\0");
        $path = $this->createTempFile($content, $name);

        return new UploadedFile($path, $name, 'image/png', UPLOAD_ERR_OK, true);
    }

    private function createTempFile(string $content, string $name): string
    {
        $path = sys_get_temp_dir().'/'.uniqid('upload-', true).'-'.$name;
        file_put_contents($path, $content);

        return $path;
    }

    private function exeFile(int $kb = 100): UploadedFile
    {
        return UploadedFile::fake()->create('malicious.exe', $kb, 'application/x-msdownload');
    }

    private function svgFile(int $kb = 100): UploadedFile
    {
        return UploadedFile::fake()->create('image.svg', $kb, 'image/svg+xml');
    }

    private function largePdf(): UploadedFile
    {
        return UploadedFile::fake()->create('large.pdf', 3072, 'application/pdf'); // 3 MB
    }

    public function test_bendahara_can_upload_pdf_under_2mb(): void
    {
        Storage::fake('private');
        $bendahara = $this->bendahara();
        $transaction = $this->draftTransaction();
        $file = $this->pdfFile(1024); // 1 MB

        $response = $this->actingAs($bendahara)
            ->post(route('attachments.store', $transaction), [
                'file' => $file,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Bukti berhasil diunggah.');

        $attachment = TransactionAttachment::query()->sole();

        $this->assertSame($transaction->id, $attachment->transaction_id);
        $this->assertSame('bukti.pdf', $attachment->original_name);
        $this->assertStringContainsString('.pdf', $attachment->stored_name);
        $this->assertSame('application/pdf', $attachment->mime_type);
        $this->assertSame(1024 * 1024, $attachment->size_bytes);
        $this->assertSame($bendahara->id, $attachment->uploaded_by);

        // Verifikasi nama file di disk adalah UUID + ekstensi
        $this->assertTrue(Str::isUuid(pathinfo($attachment->stored_name, PATHINFO_FILENAME)));
        $this->assertSame('pdf', pathinfo($attachment->stored_name, PATHINFO_EXTENSION));

        Storage::disk('private')->assertExists("attachments/{$transaction->id}/{$attachment->stored_name}");
    }

    public function test_bendahara_can_upload_jpg_and_png(): void
    {
        Storage::fake('private');
        $bendahara = $this->bendahara();
        $transaction = $this->draftTransaction();

        foreach ([$this->jpgFile(512), $this->pngFile(768)] as $file) {
            $this->actingAs($bendahara)
                ->post(route('attachments.store', $transaction), ['file' => $file])
                ->assertRedirect()
                ->assertSessionHas('status');
        }

        $this->assertSame(2, $transaction->fresh()->attachments()->count());
        $this->assertTrue($transaction->attachments->contains('mime_type', 'image/jpeg'));
        $this->assertTrue($transaction->attachments->contains('mime_type', 'image/png'));
    }

    public function test_upload_rejects_exe_and_svg(): void
    {
        $bendahara = $this->bendahara();
        $transaction = $this->draftTransaction();

        foreach ([$this->exeFile(), $this->svgFile()] as $file) {
            $this->actingAs($bendahara)
                ->post(route('attachments.store', $transaction), ['file' => $file])
                ->assertSessionHasErrors(['file']);
        }

        $this->assertSame(0, $transaction->fresh()->attachments()->count());
    }

    public function test_upload_rejects_file_over_2mb(): void
    {
        Storage::fake('private');
        $bendahara = $this->bendahara();
        $transaction = $this->draftTransaction();
        $file = $this->largePdf(); // 3 MB

        $this->actingAs($bendahara)
            ->post(route('attachments.store', $transaction), ['file' => $file])
            ->assertSessionHasErrors(['file']);

        $this->assertSame(0, $transaction->fresh()->attachments()->count());
    }

    public function test_upload_rejects_double_extension(): void
    {
        $bendahara = $this->bendahara();
        $transaction = $this->draftTransaction();

        // File valid JPEG namun bernama ekstensi ganda .php.jpg
        $file = $this->jpgFile(100, 'shell.php.jpg');

        $this->actingAs($bendahara)
            ->post(route('attachments.store', $transaction), ['file' => $file])
            ->assertSessionHasErrors(['file']);

        $this->assertSame(0, $transaction->fresh()->attachments()->count());
    }

    public function test_upload_rejects_mime_extension_mismatch(): void
    {
        $bendahara = $this->bendahara();
        $transaction = $this->draftTransaction();

        // PDF file with .jpg extension but PDF content
        $file = UploadedFile::fake()->create('fake.jpg', 100, 'application/pdf');

        $this->actingAs($bendahara)
            ->post(route('attachments.store', $transaction), ['file' => $file])
            ->assertSessionHasErrors(['file']);

        $this->assertSame(0, $transaction->fresh()->attachments()->count());
    }

    public function test_upload_rejects_empty_file(): void
    {
        $bendahara = $this->bendahara();
        $transaction = $this->draftTransaction();

        // Create an empty file
        $path = sys_get_temp_dir().'/empty-'.uniqid().'.pdf';
        file_put_contents($path, '');
        $file = new UploadedFile($path, 'empty.pdf', 'application/pdf', null, true);

        $this->actingAs($bendahara)
            ->post(route('attachments.store', $transaction), ['file' => $file])
            ->assertSessionHasErrors(['file']);

        @unlink($path);
    }

    public function test_max_3_attachments_per_transaction(): void
    {
        Storage::fake('private');
        $bendahara = $this->bendahara();
        $transaction = $this->draftTransaction();

        // Upload 3 files successfully
        for ($i = 1; $i <= 3; $i++) {
            $file = $this->pdfFile(512);
            $this->actingAs($bendahara)
                ->post(route('attachments.store', $transaction), ['file' => $file])
                ->assertRedirect();
        }

        $this->assertSame(3, $transaction->fresh()->attachments()->count());

        // 4th file should be rejected
        $this->actingAs($bendahara)
            ->post(route('attachments.store', $transaction), ['file' => $this->pdfFile(512)])
            ->assertSessionHasErrors(['file']);

        $this->assertSame(3, $transaction->fresh()->attachments()->count());
    }

    public function test_ketua_can_download_attachment(): void
    {
        Storage::fake('private');
        $bendahara = $this->bendahara();
        $ketua = $this->ketua();
        $transaction = $this->draftTransaction();
        $file = $this->pdfFile(1024);

        $this->actingAs($bendahara)
            ->post(route('attachments.store', $transaction), ['file' => $file]);

        $attachment = TransactionAttachment::query()->sole();

        $response = $this->actingAs($ketua)
            ->get(route('attachments.show', $attachment));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('Content-Disposition', 'inline; filename*=UTF-8\'\'bukti.pdf');
    }

    public function test_bendahara_can_download_own_attachment(): void
    {
        Storage::fake('private');
        $bendahara = $this->bendahara();
        $transaction = $this->draftTransaction();
        $file = $this->jpgFile(512);

        $this->actingAs($bendahara)
            ->post(route('attachments.store', $transaction), ['file' => $file]);

        $attachment = TransactionAttachment::query()->sole();

        $response = $this->actingAs($bendahara)
            ->get(route('attachments.show', $attachment));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_guest_cannot_access_attachment(): void
    {
        Storage::fake('private');
        $bendahara = $this->bendahara();
        $transaction = $this->draftTransaction();

        // Create attachment directly in database (bypass upload form)
        $attachment = TransactionAttachment::query()->create([
            'transaction_id' => $transaction->id,
            'original_name' => 'bukti.pdf',
            'stored_name' => Str::uuid()->toString().'.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024 * 1024,
            'uploaded_by' => $bendahara->id,
        ]);

        $response = $this->get(route('attachments.show', $attachment));

        $response->assertStatus(302);
        $response->assertRedirect(route('login'));
    }

    public function test_bendahara_can_delete_attachment_on_draft(): void
    {
        Storage::fake('private');
        $bendahara = $this->bendahara();
        $transaction = $this->draftTransaction();
        $file = $this->pdfFile(1024);

        $this->actingAs($bendahara)
            ->post(route('attachments.store', $transaction), ['file' => $file]);

        $attachment = TransactionAttachment::query()->sole();
        $storedPath = "attachments/{$transaction->id}/{$attachment->stored_name}";

        Storage::disk('private')->assertExists($storedPath);

        $this->actingAs($bendahara)
            ->delete(route('attachments.destroy', $attachment))
            ->assertRedirect()
            ->assertSessionHas('status', 'Bukti berhasil dihapus.');

        $this->assertDatabaseMissing('transaction_attachments', ['id' => $attachment->id]);
        Storage::disk('private')->assertMissing($storedPath);
    }

    public function test_ketua_cannot_delete_attachment(): void
    {
        Storage::fake('private');
        $bendahara = $this->bendahara();
        $ketua = $this->ketua();
        $transaction = $this->draftTransaction();
        $file = $this->pdfFile(1024);

        $this->actingAs($bendahara)
            ->post(route('attachments.store', $transaction), ['file' => $file]);

        $attachment = TransactionAttachment::query()->sole();

        $this->actingAs($ketua)
            ->delete(route('attachments.destroy', $attachment))
            ->assertForbidden();

        $this->assertDatabaseHas('transaction_attachments', ['id' => $attachment->id]);
    }

    public function test_attachment_cannot_be_uploaded_to_pending_transaction(): void
    {
        Storage::fake('private');
        $bendahara = $this->bendahara();
        $transaction = Transaction::factory()->create([
            'status' => Transaction::STATUS_MENUNGGU_VERIFIKASI,
            'created_by' => $bendahara->id,
        ]);
        $file = $this->pdfFile(512);

        $this->actingAs($bendahara)
            ->post(route('attachments.store', $transaction), ['file' => $file])
            ->assertForbidden();

        $this->assertSame(0, $transaction->fresh()->attachments()->count());
    }

    public function test_attachment_cannot_be_uploaded_to_verified_transaction(): void
    {
        Storage::fake('private');
        $bendahara = $this->bendahara();
        $transaction = Transaction::factory()->create([
            'status' => Transaction::STATUS_TERVERIFIKASI,
            'created_by' => $bendahara->id,
        ]);
        $file = $this->pdfFile(512);

        $this->actingAs($bendahara)
            ->post(route('attachments.store', $transaction), ['file' => $file])
            ->assertForbidden();

        $this->assertSame(0, $transaction->fresh()->attachments()->count());
    }

    public function test_original_name_sanitized_and_limited(): void
    {
        Storage::fake('private');
        $bendahara = $this->bendahara();
        $transaction = $this->draftTransaction();

        // File with dangerous characters and long name
        $longName = str_repeat('a', 200).'.pdf';
        $file = UploadedFile::fake()->create($longName, 512, 'application/pdf');

        $this->actingAs($bendahara)
            ->post(route('attachments.store', $transaction), ['file' => $file])
            ->assertRedirect();

        $attachment = TransactionAttachment::query()->sole();

        $this->assertLessThanOrEqual(150, mb_strlen($attachment->original_name));
        $this->assertStringNotContainsString('../', $attachment->original_name);
        $this->assertStringNotContainsString('..\\', $attachment->original_name);
    }

    public function test_attachment_not_accessible_via_public_url(): void
    {
        Storage::fake('private');
        $bendahara = $this->bendahara();
        $transaction = $this->draftTransaction();

        // Create attachment directly in database
        $attachment = TransactionAttachment::query()->create([
            'transaction_id' => $transaction->id,
            'original_name' => 'bukti.pdf',
            'stored_name' => Str::uuid()->toString().'.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024 * 1024,
            'uploaded_by' => $bendahara->id,
        ]);

        // Coba akses via URL publik (harus gagal karena tidak ada route publik)
        // Route attachments.show memerlukan autentikasi
        $response = $this->get(route('attachments.show', $attachment));

        $response->assertStatus(302);
        $response->assertRedirect(route('login'));
    }

    public function test_multiple_attachments_shown_with_tabs_in_preview(): void
    {
        Storage::fake('private');
        $bendahara = $this->bendahara();
        $transaction = $this->draftTransaction();

        $this->actingAs($bendahara)
            ->post(route('attachments.store', $transaction), ['file' => $this->pdfFile(512)]);
        $this->actingAs($bendahara)
            ->post(route('attachments.store', $transaction), ['file' => $this->jpgFile(512)]);

        $response = $this->actingAs($bendahara)
            ->get(route('transactions.show', $transaction));

        $response->assertOk();
        $response->assertSee('nav-tabs', false); // Tab navigation present
        $response->assertSee('tab-content', false);
        $response->assertSee('bukti.pdf', false);
        $response->assertSee('bukti.jpg', false);
    }

    public function test_image_preview_shows_lightbox_button(): void
    {
        Storage::fake('private');
        $bendahara = $this->bendahara();
        $transaction = $this->draftTransaction();

        $this->actingAs($bendahara)
            ->post(route('attachments.store', $transaction), ['file' => $this->jpgFile(512)]);

        $response = $this->actingAs($bendahara)
            ->get(route('transactions.show', $transaction));

        $response->assertOk();
        $response->assertSee('Buka di Tab Baru', false);
        $response->assertSee('Unduh Asli', false);
        $response->assertSee('img-fluid', false);
    }

    public function test_pdf_preview_shows_iframe_and_fallback(): void
    {
        Storage::fake('private');
        $bendahara = $this->bendahara();
        $transaction = $this->draftTransaction();

        $this->actingAs($bendahara)
            ->post(route('attachments.store', $transaction), ['file' => $this->pdfFile(512)]);

        $response = $this->actingAs($bendahara)
            ->get(route('transactions.show', $transaction));

        $response->assertOk();
        $response->assertSee('<iframe', false);
        $response->assertSee('Buka di Tab Baru', false);
        $response->assertSee('Unduh Asli', false);
    }

    public function test_content_disposition_inline_for_preview_types(): void
    {
        Storage::fake('private');
        $bendahara = $this->bendahara();
        $transaction = $this->draftTransaction();

        foreach ([$this->jpgFile(), $this->pngFile(), $this->pdfFile()] as $file) {
            $this->actingAs($bendahara)
                ->post(route('attachments.store', $transaction), ['file' => $file]);

            $attachment = TransactionAttachment::query()->latest()->first();

            $response = $this->actingAs($bendahara)
                ->get(route('attachments.show', $attachment));

            $response->assertOk();
            $disposition = $response->headers->get('Content-Disposition');
            $this->assertStringContainsString('inline', $disposition);
        }
    }
}
