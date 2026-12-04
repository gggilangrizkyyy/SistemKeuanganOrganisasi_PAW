<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_bendahara_can_view_category_index(): void
    {
        $bendahara = User::factory()->bendahara()->create();

        Category::factory()->income()->create([
            'name' => 'Iuran Anggota',
            'created_by' => $bendahara->id,
        ]);

        $this->actingAs($bendahara)
            ->get(route('categories.index'))
            ->assertOk()
            ->assertSee('Iuran Anggota')
            ->assertSee('Pemasukan')
            ->assertSee('Tambah Kategori');
    }

    public function test_ketua_can_view_categories_but_not_write_actions(): void
    {
        $bendahara = User::factory()->bendahara()->create();
        $ketua = User::factory()->ketua()->create();

        Category::factory()->income()->create([
            'name' => 'Iuran Anggota',
            'created_by' => $bendahara->id,
        ]);

        $this->actingAs($ketua)
            ->get(route('categories.index'))
            ->assertOk()
            ->assertSee('Iuran Anggota')
            ->assertDontSee('Tambah Kategori')
            ->assertDontSee('Hapus');
    }

    public function test_bendahara_can_open_create_and_edit_forms(): void
    {
        $bendahara = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create([
            'name' => 'Iuran Anggota',
            'created_by' => $bendahara->id,
        ]);

        $this->actingAs($bendahara)
            ->get(route('categories.create'))
            ->assertOk()
            ->assertSee('Nama Kategori')
            ->assertSee('Jenis Kategori');

        $this->actingAs($bendahara)
            ->get(route('categories.edit', $category))
            ->assertOk()
            ->assertSee('Iuran Anggota')
            ->assertSee('Jenis Kategori');
    }

    public function test_edit_form_locks_type_for_used_category(): void
    {
        $bendahara = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create([
            'name' => 'Iuran Anggota',
            'created_by' => $bendahara->id,
        ]);

        Transaction::factory()->income()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
        ]);

        $this->actingAs($bendahara)
            ->get(route('categories.edit', $category))
            ->assertOk()
            ->assertSee('Jenis tidak dapat diubah karena kategori sudah dipakai transaksi.')
            ->assertSee('name="type"', false);
    }

    public function test_bendahara_can_create_category(): void
    {
        $bendahara = User::factory()->bendahara()->create();

        $response = $this->actingAs($bendahara)->post(route('categories.store'), [
            'name' => 'Konsumsi Acara',
            'type' => Category::TYPE_PENGELUARAN,
        ]);

        $response->assertRedirect(route('categories.index'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('categories', [
            'name' => 'Konsumsi Acara',
            'type' => Category::TYPE_PENGELUARAN,
            'is_active' => true,
            'created_by' => $bendahara->id,
        ]);
    }

    public function test_category_name_must_be_unique_per_type_case_insensitively(): void
    {
        $bendahara = User::factory()->bendahara()->create();

        Category::factory()->expense()->create([
            'name' => 'Konsumsi Acara',
            'created_by' => $bendahara->id,
        ]);

        $response = $this->actingAs($bendahara)->post(route('categories.store'), [
            'name' => 'konsumsi acara',
            'type' => Category::TYPE_PENGELUARAN,
        ]);

        $response->assertSessionHasErrors(['name']);
        $this->assertSame(1, Category::query()->where('type', Category::TYPE_PENGELUARAN)->count());
    }

    public function test_same_name_is_allowed_for_different_category_type(): void
    {
        $bendahara = User::factory()->bendahara()->create();

        Category::factory()->expense()->create([
            'name' => 'Konsumsi Acara',
            'created_by' => $bendahara->id,
        ]);

        $this->actingAs($bendahara)
            ->post(route('categories.store'), [
                'name' => 'Konsumsi Acara',
                'type' => Category::TYPE_PEMASUKAN,
            ])
            ->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', [
            'name' => 'Konsumsi Acara',
            'type' => Category::TYPE_PEMASUKAN,
        ]);
    }

    public function test_category_name_is_required_and_limited_to_100_characters(): void
    {
        $bendahara = User::factory()->bendahara()->create();

        $this->actingAs($bendahara)
            ->post(route('categories.store'), [
                'name' => '',
                'type' => Category::TYPE_PEMASUKAN,
            ])
            ->assertSessionHasErrors(['name']);

        $this->actingAs($bendahara)
            ->post(route('categories.store'), [
                'name' => str_repeat('a', 101),
                'type' => Category::TYPE_PEMASUKAN,
            ])
            ->assertSessionHasErrors(['name']);

        $this->assertSame(0, Category::query()->count());
    }

    public function test_category_used_by_soft_deleted_transaction_cannot_be_deleted(): void
    {
        $bendahara = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create(['created_by' => $bendahara->id]);

        $transaction = Transaction::factory()->income()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
        ]);
        $transaction->delete();

        $response = $this->actingAs($bendahara)
            ->delete(route('categories.destroy', $category));

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        $this->actingAs($bendahara)
            ->get(route('categories.index'))
            ->assertOk()
            ->assertSee('Nonaktifkan');
    }

    public function test_unused_category_can_be_deleted(): void
    {
        $bendahara = User::factory()->bendahara()->create();
        $category = Category::factory()->create(['created_by' => $bendahara->id]);

        $this->actingAs($bendahara)
            ->delete(route('categories.destroy', $category))
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_type_cannot_change_when_used_by_transaction(): void
    {
        $bendahara = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create([
            'name' => 'Iuran Anggota',
            'created_by' => $bendahara->id,
        ]);

        Transaction::factory()->income()->create([
            'category_id' => $category->id,
            'created_by' => $bendahara->id,
        ]);

        $response = $this->actingAs($bendahara)->put(route('categories.update', $category), [
            'name' => 'Iuran Anggota',
            'type' => Category::TYPE_PENGELUARAN,
        ]);

        $response->assertSessionHasErrors(['type']);
        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'type' => Category::TYPE_PEMASUKAN,
        ]);
    }

    public function test_category_type_can_change_when_unused(): void
    {
        $bendahara = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create([
            'name' => 'Iuran Anggota',
            'created_by' => $bendahara->id,
        ]);

        $this->actingAs($bendahara)
            ->put(route('categories.update', $category), [
                'name' => 'Iuran Anggota',
                'type' => Category::TYPE_PENGELUARAN,
            ])
            ->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'type' => Category::TYPE_PENGELUARAN,
        ]);
    }

    public function test_category_name_uniqueness_excludes_the_category_being_updated(): void
    {
        $bendahara = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create([
            'name' => 'Iuran Anggota',
            'created_by' => $bendahara->id,
        ]);

        $this->actingAs($bendahara)
            ->put(route('categories.update', $category), [
                'name' => 'Iuran Anggota',
                'type' => Category::TYPE_PEMASUKAN,
            ])
            ->assertRedirect(route('categories.index'));
    }

    public function test_bendahara_can_toggle_category_active_state(): void
    {
        $bendahara = User::factory()->bendahara()->create();
        $category = Category::factory()->active()->create(['created_by' => $bendahara->id]);

        $this->actingAs($bendahara)
            ->patch(route('categories.toggle', $category))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'is_active' => false,
        ]);

        $this->actingAs($bendahara)->patch(route('categories.toggle', $category));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'is_active' => true,
        ]);
    }

    public function test_active_scope_excludes_inactive_categories(): void
    {
        $bendahara = User::factory()->bendahara()->create();

        Category::factory()->active()->create([
            'name' => 'Aktif',
            'created_by' => $bendahara->id,
        ]);
        Category::factory()->inactive()->create([
            'name' => 'Nonaktif',
            'created_by' => $bendahara->id,
        ]);

        $names = Category::query()->active()->pluck('name')->all();

        $this->assertSame(['Aktif'], $names);
        $this->assertSame(2, Category::query()->count());
    }

    public function test_ketua_is_forbidden_from_every_category_write_route(): void
    {
        $bendahara = User::factory()->bendahara()->create();
        $category = Category::factory()->create(['created_by' => $bendahara->id]);
        $ketua = User::factory()->ketua()->create();

        $this->actingAs($ketua);

        $this->get(route('categories.create'))->assertForbidden();
        $this->post(route('categories.store'), [
            'name' => 'Kategori Baru',
            'type' => Category::TYPE_PEMASUKAN,
        ])->assertForbidden();
        $this->get(route('categories.edit', $category))->assertForbidden();
        $this->put(route('categories.update', $category), [
            'name' => 'Nama Baru',
            'type' => Category::TYPE_PEMASUKAN,
        ])->assertForbidden();
        $this->delete(route('categories.destroy', $category))->assertForbidden();
        $this->patch(route('categories.toggle', $category))->assertForbidden();

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => $category->name,
        ]);
        $this->assertSame(1, Category::query()->count());
        $this->assertDatabaseMissing('categories', ['name' => 'Kategori Baru']);
    }

    public function test_guest_is_redirected_from_category_routes(): void
    {
        $this->get(route('categories.index'))->assertRedirect(route('login'));
        $this->post(route('categories.store'))->assertRedirect(route('login'));
    }
}
