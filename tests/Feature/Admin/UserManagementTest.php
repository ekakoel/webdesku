<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private const STRONG_PASSWORD = 'Rahasia-Desa-2026';

    public function test_admin_can_create_users_with_admin_operator_or_aparat_role(): void
    {
        $admin = $this->user('admin');

        foreach (['admin', 'operator', 'aparat'] as $role) {
            $this->actingAs($admin)->post(route('admin.users.store'), [
                'name' => "  User   {$role} ",
                'email' => " {$role}.BARU@Desa.test ",
                'role' => $role,
                'password' => self::STRONG_PASSWORD,
                'password_confirmation' => self::STRONG_PASSWORD,
            ])->assertRedirect(route('admin.users.index'))->assertSessionHasNoErrors();

            $created = User::query()->where('email', "{$role}.baru@desa.test")->firstOrFail();
            $this->assertSame("User {$role}", $created->name);
            $this->assertSame($role, $created->role);
            $this->assertTrue($created->is_active);
            $this->assertNotNull($created->email_verified_at);
            $this->assertTrue(Hash::check(self::STRONG_PASSWORD, $created->password));
        }
    }

    public function test_new_user_can_log_in_with_given_password(): void
    {
        $this->actingAs($this->user('admin'))->post(route('admin.users.store'), [
            'name' => 'Operator Baru',
            'email' => 'operator@desa.test',
            'role' => 'operator',
            'password' => self::STRONG_PASSWORD,
            'password_confirmation' => self::STRONG_PASSWORD,
        ]);
        auth()->logout();

        $this->post('/login', ['email' => 'operator@desa.test', 'password' => self::STRONG_PASSWORD])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();
    }

    public function test_admin_cannot_assign_super_admin_or_unknown_roles(): void
    {
        $admin = $this->user('admin');

        foreach (['super_admin', 'kepala_desa', 'public'] as $role) {
            $this->actingAs($admin)->from(route('admin.users.create'))->post(route('admin.users.store'), [
                'name' => 'X',
                'email' => "{$role}@desa.test",
                'role' => $role,
                'password' => self::STRONG_PASSWORD,
                'password_confirmation' => self::STRONG_PASSWORD,
            ])->assertSessionHasErrors('role');
        }

        $this->assertDatabaseMissing('users', ['email' => 'super_admin@desa.test']);
    }

    public function test_user_creation_validates_email_and_password(): void
    {
        $admin = $this->user('admin');
        $existing = $this->user('aparat');

        $this->actingAs($admin)->from(route('admin.users.create'))->post(route('admin.users.store'), [
            'name' => 'Duplikat',
            'email' => $existing->email,
            'role' => 'aparat',
            'password' => 'short',
            'password_confirmation' => 'beda',
        ])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_operator_aparat_and_public_cannot_manage_users(): void
    {
        $target = $this->user('aparat');

        foreach (['operator', 'aparat', 'public'] as $role) {
            $actor = $this->user($role);
            $this->actingAs($actor)->get(route('admin.users.index'))->assertForbidden();
            $this->actingAs($actor)->get(route('admin.users.create'))->assertForbidden();
            $this->actingAs($actor)->post(route('admin.users.store'), [
                'name' => 'X', 'email' => "x-{$role}@desa.test", 'role' => 'admin',
                'password' => self::STRONG_PASSWORD, 'password_confirmation' => self::STRONG_PASSWORD,
            ])->assertForbidden();
            $this->actingAs($actor)->put(route('admin.users.update', $target), [
                'name' => 'X', 'email' => $target->email, 'role' => 'admin', 'is_active' => '1',
            ])->assertForbidden();
        }

        $this->assertSame('aparat', $target->fresh()->role);
    }

    public function test_super_admin_is_hidden_from_admin(): void
    {
        $admin = $this->user('admin');
        $developer = User::factory()->create(['role' => 'super_admin', 'name' => 'Developer Rahasia', 'email' => 'dev@internal.test']);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($admin->email)
            ->assertDontSee('Developer Rahasia')
            ->assertDontSee('dev@internal.test');

        $this->actingAs($admin)->get(route('admin.users.index', ['role' => 'super_admin']))
            ->assertOk()
            ->assertDontSee('dev@internal.test');

        $this->actingAs($admin)->get(route('admin.users.create'))
            ->assertOk()
            ->assertDontSee('value="super_admin"', false);

        $this->actingAs($admin)->get(route('admin.users.edit', $developer))->assertNotFound();

        // 404 harus muncul sebelum validasi agar keberadaan akun tidak terungkap.
        $this->actingAs($admin)->put(route('admin.users.update', $developer), [])->assertNotFound();
        $this->actingAs($admin)->put(route('admin.users.update', $developer), [
            'name' => 'Diambil Alih', 'email' => 'dev@internal.test', 'role' => 'aparat', 'is_active' => '0',
        ])->assertNotFound();

        $developer->refresh();
        $this->assertSame('super_admin', $developer->role);
        $this->assertTrue($developer->is_active);
    }

    public function test_super_admin_sees_everyone_and_can_appoint_the_first_admin(): void
    {
        $developer = $this->user('super_admin');
        $aparat = $this->user('aparat');

        $this->actingAs($developer)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($developer->email)
            ->assertSee('value="super_admin"', false);

        $this->actingAs($developer)->put(route('admin.users.update', $aparat), [
            'name' => $aparat->name, 'email' => $aparat->email, 'role' => 'admin', 'is_active' => '1',
        ])->assertRedirect(route('admin.users.index'))->assertSessionHasNoErrors();

        $this->assertSame('admin', $aparat->fresh()->role);
    }

    public function test_admin_can_create_another_admin_and_change_roles(): void
    {
        $admin = $this->user('admin');
        $operator = $this->user('operator');

        $this->actingAs($admin)->put(route('admin.users.update', $operator), [
            'name' => $operator->name, 'email' => $operator->email, 'role' => 'admin', 'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame('admin', $operator->fresh()->role);
    }

    public function test_user_cannot_change_own_role_or_deactivate_self(): void
    {
        $admin = $this->user('admin');
        $this->user('admin');

        $this->actingAs($admin)->from(route('admin.users.edit', $admin))->put(route('admin.users.update', $admin), [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'operator', 'is_active' => '1',
        ])->assertSessionHasErrors('role');

        $this->actingAs($admin)->from(route('admin.users.edit', $admin))->put(route('admin.users.update', $admin), [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'admin', 'is_active' => '0',
        ])->assertSessionHasErrors('is_active');

        $admin->refresh();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->is_active);
    }

    public function test_last_active_admin_cannot_be_demoted_or_deactivated(): void
    {
        $developer = $this->user('super_admin');
        $onlyAdmin = $this->user('admin');

        $this->actingAs($developer)->from(route('admin.users.edit', $onlyAdmin))->put(route('admin.users.update', $onlyAdmin), [
            'name' => $onlyAdmin->name, 'email' => $onlyAdmin->email, 'role' => 'operator', 'is_active' => '1',
        ])->assertSessionHasErrors('role');

        $this->actingAs($developer)->from(route('admin.users.edit', $onlyAdmin))->put(route('admin.users.update', $onlyAdmin), [
            'name' => $onlyAdmin->name, 'email' => $onlyAdmin->email, 'role' => 'admin', 'is_active' => '0',
        ])->assertSessionHasErrors('is_active');

        $this->assertSame('admin', $onlyAdmin->fresh()->role);
        $this->assertTrue($onlyAdmin->fresh()->is_active);
    }

    public function test_deactivated_user_cannot_log_in_and_existing_session_is_ended(): void
    {
        $admin = $this->user('admin');
        $operator = $this->user('operator');
        $oldRememberToken = $operator->remember_token;

        $this->actingAs($admin)->put(route('admin.users.update', $operator), [
            'name' => $operator->name, 'email' => $operator->email, 'role' => 'operator', 'is_active' => '0',
        ])->assertSessionHasNoErrors();

        $operator->refresh();
        $this->assertFalse($operator->is_active);
        $this->assertNotSame($oldRememberToken, $operator->remember_token);

        // Sesi lama langsung diputus.
        $this->actingAs($operator)->get(route('admin.news.index'))->assertRedirect(route('login'));
        $this->assertGuest();

        // Login baru ditolak.
        $this->post('/login', ['email' => $operator->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /**
     * Regresi: menghapus baris sesi target membuat formulir yang sedang
     * terbuka di browser target gagal dengan 419 (token CSRF tanpa sesi).
     */
    public function test_user_management_never_deletes_session_rows(): void
    {
        $admin = $this->user('admin');
        $target = $this->user('aparat');
        DB::table('sessions')->insert([
            'id' => 'sesi-target-di-browser-lain',
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => base64_encode(serialize([])),
            'last_activity' => now()->timestamp,
        ]);

        foreach ([
            ['role' => 'operator', 'is_active' => '1'],
            ['role' => 'operator', 'is_active' => '0'],
            ['role' => 'aparat', 'is_active' => '1', 'password' => self::STRONG_PASSWORD, 'password_confirmation' => self::STRONG_PASSWORD],
        ] as $change) {
            $this->actingAs($admin)->put(route('admin.users.update', $target), [
                'name' => $target->name, 'email' => $target->email, ...$change,
            ])->assertSessionHasNoErrors();
        }

        $this->assertDatabaseHas('sessions', ['id' => 'sesi-target-di-browser-lain']);
    }

    public function test_role_change_takes_effect_on_the_target_next_request_without_logout(): void
    {
        $admin = $this->user('admin');
        $target = $this->user('aparat');

        $this->actingAs($target)->get(route('admin.village-populations.index'))->assertForbidden();

        $this->actingAs($admin)->put(route('admin.users.update', $target), [
            'name' => $target->name, 'email' => $target->email, 'role' => 'operator', 'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $this->actingAs($target->fresh())->get(route('admin.village-populations.index'))->assertOk();
        $this->assertAuthenticatedAs($target->fresh());
    }

    public function test_password_reset_by_admin_signs_out_the_targets_other_sessions(): void
    {
        $target = $this->user('aparat');

        // Target login lewat form agar AuthenticateSession menyimpan sidik password di sesi.
        $this->post('/login', ['email' => $target->email, 'password' => 'password']);
        $this->get(route('admin.dashboard'))->assertOk();

        app(UserManagementService::class)->update($this->user('admin'), $target, [
            'name' => $target->name, 'email' => $target->email, 'role' => 'aparat', 'is_active' => true,
            'password' => self::STRONG_PASSWORD,
        ]);

        // Simulasikan request baru dari browser target (guard memuat ulang user dari DB).
        $this->app['auth']->forgetGuards();

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_changing_own_password_keeps_current_session(): void
    {
        $user = $this->user('admin');

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->put('/password', [
            'current_password' => 'password',
            'password' => self::STRONG_PASSWORD,
            'password_confirmation' => self::STRONG_PASSWORD,
        ])->assertSessionHasNoErrors();

        $this->get(route('admin.dashboard'))->assertOk();
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_reactivated_user_can_log_in_again(): void
    {
        $admin = $this->user('admin');
        $aparat = User::factory()->create(['role' => 'aparat', 'is_active' => false]);

        $this->actingAs($admin)->put(route('admin.users.update', $aparat), [
            'name' => $aparat->name, 'email' => $aparat->email, 'role' => 'aparat', 'is_active' => '1',
        ])->assertSessionHasNoErrors();
        auth()->logout();

        $this->post('/login', ['email' => $aparat->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($aparat->fresh());
    }

    public function test_admin_can_reset_another_users_password(): void
    {
        $admin = $this->user('admin');
        $aparat = $this->user('aparat');

        $this->actingAs($admin)->put(route('admin.users.update', $aparat), [
            'name' => $aparat->name, 'email' => $aparat->email, 'role' => 'aparat', 'is_active' => '1',
            'password' => self::STRONG_PASSWORD, 'password_confirmation' => self::STRONG_PASSWORD,
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check(self::STRONG_PASSWORD, $aparat->fresh()->password));
    }

    public function test_empty_password_on_update_keeps_existing_password(): void
    {
        $admin = $this->user('admin');
        $aparat = $this->user('aparat');
        $hash = $aparat->password;

        $this->actingAs($admin)->put(route('admin.users.update', $aparat), [
            'name' => 'Nama Baru', 'email' => $aparat->email, 'role' => 'aparat', 'is_active' => '1',
            'password' => '', 'password_confirmation' => '',
        ])->assertSessionHasNoErrors();

        $this->assertSame($hash, $aparat->fresh()->password);
        $this->assertSame('Nama Baru', $aparat->fresh()->name);
    }

    public function test_users_cannot_be_deleted(): void
    {
        $admin = $this->user('admin');
        $aparat = $this->user('aparat');

        $this->actingAs($admin)->delete("/admin/users/{$aparat->id}")->assertStatus(405);
        $this->assertNotNull($aparat->fresh());
    }

    public function test_existing_public_user_can_be_promoted(): void
    {
        $admin = $this->user('admin');
        $public = $this->user('public');

        $this->actingAs($admin)->get(route('admin.users.edit', $public))->assertOk()->assertSee('Publik');

        $this->actingAs($admin)->put(route('admin.users.update', $public), [
            'name' => $public->name, 'email' => $public->email, 'role' => 'aparat', 'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame('aparat', $public->fresh()->role);
    }

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }
}
