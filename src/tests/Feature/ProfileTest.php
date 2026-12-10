<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_profile_and_password_routes(): void
    {
        $this->get(route('profile.edit'))
            ->assertRedirect(route('login'));

        $this->put(route('profile.update'), [
            'name' => 'Pengunjung',
            'email' => 'pengunjung@example.test',
        ])->assertRedirect(route('login'));

        $this->put(route('profile.password'), [
            'current_password' => 'password',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertRedirect(route('login'));
    }

    public function test_bendahara_and_ketua_can_view_their_profile(): void
    {
        foreach ([User::factory()->bendahara()->create(), User::factory()->ketua()->create()] as $user) {
            $this->actingAs($user)
                ->get(route('profile.edit'))
                ->assertOk()
                ->assertSee('Profil &amp; Keamanan', false)
                ->assertSee($user->name)
                ->assertSee($user->email)
                ->assertSee('Ganti Password');
        }
    }

    public function test_user_can_update_name_and_email(): void
    {
        $user = User::factory()->bendahara()->create([
            'name' => 'Nama Lama',
            'email' => 'lama@example.test',
        ]);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'name' => '  Nama Baru  ',
                'email' => '  BARU@Example.Test  ',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'Profil berhasil diperbarui.');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru',
            'email' => 'baru@example.test',
        ]);
    }

    public function test_profile_update_rejects_email_already_used_by_another_account(): void
    {
        $user = User::factory()->bendahara()->create(['email' => 'saya@example.test']);
        User::factory()->ketua()->create(['email' => 'dipakai@example.test']);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'name' => $user->name,
                'email' => 'dipakai@example.test',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'saya@example.test',
        ]);
    }

    public function test_profile_update_validates_required_and_email_format(): void
    {
        $user = User::factory()->bendahara()->create();

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'name' => '',
                'email' => 'bukan-email',
            ])
            ->assertSessionHasErrors(['name', 'email']);
    }

    public function test_profile_update_ignores_role_and_other_protected_fields(): void
    {
        $user = User::factory()->bendahara()->create();
        $ketuaRole = Role::query()->firstOrCreate(
            ['name' => Role::KETUA_PENGAWAS],
            ['display_name' => 'Ketua/Pengawas'],
        );

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'name' => 'Tetap Bendahara',
                'email' => 'tetap@example.test',
                'role_id' => $ketuaRole->id,
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role_id' => $user->role_id,
            'name' => 'Tetap Bendahara',
        ]);
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $user = User::factory()->bendahara()->create(['password' => 'password']);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.password'), [
                'current_password' => 'password-salah',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_password_change_requires_confirmation_and_minimum_length(): void
    {
        $user = User::factory()->bendahara()->create(['password' => 'password']);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.password'), [
                'current_password' => 'password',
                'password' => 'pendek',
                'password_confirmation' => 'beda',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_user_can_change_password_with_correct_current_password(): void
    {
        $user = User::factory()->bendahara()->create(['password' => 'password']);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.password'), [
                'current_password' => 'password',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'Password berhasil diubah.');

        $user->refresh();

        $this->assertFalse(Hash::check('password', $user->password));
        $this->assertTrue(Hash::check('password-baru', $user->password));
        $this->assertStringStartsWith('$2y$', $user->password);
    }

    public function test_user_can_login_with_the_new_password(): void
    {
        $user = User::factory()->bendahara()->create([
            'email' => 'ganti@example.test',
            'password' => 'password',
        ]);

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'password',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ]);

        $this->post(route('logout'));
        $this->post(route('login'), [
            'email' => 'ganti@example.test',
            'password' => 'password-baru',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user->fresh());
    }
}
