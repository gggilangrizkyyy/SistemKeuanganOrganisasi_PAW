<?php

namespace Tests\Feature\Security;

use App\Models\Category;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\TransactionAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['auth', 'role:'.Role::BENDAHARA])
            ->get('/__test/bendahara-only', fn () => 'bendahara');

        Route::middleware(['auth', 'role:'.Role::KETUA_PENGAWAS])
            ->get('/__test/ketua-only', fn () => 'ketua');
    }

    public function test_guest_is_redirected_from_protected_test_route(): void
    {
        $this->get('/__test/bendahara-only')->assertRedirect('/login');
    }

    public function test_bendahara_can_access_bendahara_only_route(): void
    {
        $user = User::factory()->bendahara()->create();

        $this->actingAs($user)->get('/__test/bendahara-only')->assertOk();
    }

    public function test_ketua_is_forbidden_from_bendahara_only_route(): void
    {
        $user = User::factory()->ketua()->create();

        $this->actingAs($user)->get('/__test/bendahara-only')->assertForbidden();
    }

    public function test_bendahara_is_forbidden_from_ketua_only_route(): void
    {
        $user = User::factory()->bendahara()->create();

        $this->actingAs($user)->get('/__test/ketua-only')->assertForbidden();
    }

    public function test_category_policy_matches_access_matrix(): void
    {
        $bendahara = User::factory()->bendahara()->create();
        $ketua = User::factory()->ketua()->create();
        $category = Category::factory()->create(['created_by' => $bendahara->id]);

        $this->assertTrue(Gate::forUser($bendahara)->allows('viewAny', Category::class));
        $this->assertTrue(Gate::forUser($ketua)->allows('viewAny', Category::class));

        $this->assertTrue(Gate::forUser($bendahara)->allows('create', Category::class));
        $this->assertFalse(Gate::forUser($ketua)->allows('create', Category::class));

        $this->assertTrue(Gate::forUser($bendahara)->allows('update', $category));
        $this->assertFalse(Gate::forUser($ketua)->allows('update', $category));

        $this->assertTrue(Gate::forUser($bendahara)->allows('delete', $category));
        $this->assertFalse(Gate::forUser($ketua)->allows('delete', $category));
    }

    public function test_transaction_policy_matches_access_matrix(): void
    {
        $bendahara = User::factory()->bendahara()->create();
        $ketua = User::factory()->ketua()->create();

        $draft = Transaction::factory()->create([
            'status' => Transaction::STATUS_DRAFT,
            'created_by' => $bendahara->id,
        ]);

        $pending = Transaction::factory()->create([
            'status' => Transaction::STATUS_MENUNGGU_VERIFIKASI,
            'created_by' => $bendahara->id,
        ]);

        $verified = Transaction::factory()->create([
            'status' => Transaction::STATUS_TERVERIFIKASI,
            'created_by' => $bendahara->id,
            'verified_by' => $ketua->id,
            'verified_at' => now(),
        ]);

        // Buat transaksi: hanya Bendahara.
        $this->assertTrue(Gate::forUser($bendahara)->allows('create', Transaction::class));
        $this->assertFalse(Gate::forUser($ketua)->allows('create', Transaction::class));

        // Edit: Bendahara pada draft/terverifikasi; pending terkunci (BR-12).
        $this->assertTrue(Gate::forUser($bendahara)->allows('update', $draft));
        $this->assertTrue(Gate::forUser($bendahara)->allows('update', $verified));
        $this->assertFalse(Gate::forUser($bendahara)->allows('update', $pending));
        $this->assertFalse(Gate::forUser($ketua)->allows('update', $draft));

        // Hapus: sama seperti edit, pending terkunci.
        $this->assertTrue(Gate::forUser($bendahara)->allows('delete', $draft));
        $this->assertFalse(Gate::forUser($bendahara)->allows('delete', $pending));
        $this->assertFalse(Gate::forUser($ketua)->allows('delete', $draft));

        // Verifikasi/tolak: hanya Ketua dan hanya saat pending (BR-03).
        $this->assertTrue(Gate::forUser($ketua)->allows('verify', $pending));
        $this->assertTrue(Gate::forUser($ketua)->allows('reject', $pending));
        $this->assertFalse(Gate::forUser($ketua)->allows('verify', $draft));
        $this->assertFalse(Gate::forUser($bendahara)->allows('verify', $pending));

        // Audit: hanya Ketua.
        $this->assertTrue(Gate::forUser($ketua)->allows('viewAudit', $verified));
        $this->assertFalse(Gate::forUser($bendahara)->allows('viewAudit', $verified));

        // Unggah bukti: Bendahara pada draft/ditolak.
        $this->assertTrue(Gate::forUser($bendahara)->allows('upload', $draft));
        $this->assertFalse(Gate::forUser($bendahara)->allows('upload', $pending));
        $this->assertFalse(Gate::forUser($ketua)->allows('upload', $draft));

        // Lihat bukti: kedua role.
        $this->assertTrue(Gate::forUser($bendahara)->allows('viewAttachment', $verified));
        $this->assertTrue(Gate::forUser($ketua)->allows('viewAttachment', $verified));
    }

    public function test_submit_requires_draft_or_rejected_and_at_least_one_attachment(): void
    {
        $bendahara = User::factory()->bendahara()->create();
        $ketua = User::factory()->ketua()->create();

        $draft = Transaction::factory()->create([
            'status' => Transaction::STATUS_DRAFT,
            'created_by' => $bendahara->id,
        ]);

        $this->assertFalse(Gate::forUser($bendahara)->allows('submit', $draft));

        TransactionAttachment::create([
            'transaction_id' => $draft->id,
            'original_name' => 'bukti.pdf',
            'stored_name' => 'bukti-uuid.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
            'uploaded_by' => $bendahara->id,
        ]);

        $this->assertTrue(Gate::forUser($bendahara)->allows('submit', $draft));

        $rejected = Transaction::factory()->create([
            'status' => Transaction::STATUS_DITOLAK,
            'created_by' => $bendahara->id,
        ]);

        $this->assertFalse(Gate::forUser($bendahara)->allows('submit', $rejected));
        $this->assertFalse(Gate::forUser($ketua)->allows('submit', $draft));
    }
}
