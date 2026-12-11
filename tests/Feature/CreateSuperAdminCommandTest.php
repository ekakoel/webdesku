<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateSuperAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_verified_active_super_admin(): void
    {
        $this->artisan('webdesku:create-super-admin', ['--name' => 'Developer', '--email' => 'Dev@Example.test'])
            ->expectsQuestion('Password (tidak tampil saat diketik)', 'Rahasia-Dev-2026')
            ->expectsQuestion('Ulangi password', 'Rahasia-Dev-2026')
            ->assertSuccessful();

        $user = User::query()->where('email', 'dev@example.test')->firstOrFail();
        $this->assertSame('super_admin', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('Rahasia-Dev-2026', $user->password));
    }

    public function test_it_rejects_duplicate_email_and_mismatched_password(): void
    {
        User::factory()->create(['email' => 'dev@example.test']);

        $this->artisan('webdesku:create-super-admin', ['--name' => 'Developer', '--email' => 'dev@example.test'])
            ->expectsQuestion('Password (tidak tampil saat diketik)', 'Rahasia-Dev-2026')
            ->expectsQuestion('Ulangi password', 'Berbeda-2026')
            ->assertFailed();

        $this->assertSame(1, User::query()->count());
        $this->assertDatabaseMissing('users', ['role' => 'super_admin']);
    }
}
