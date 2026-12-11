<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Aturan bisnis Manajemen User:
 * - user tidak pernah dihapus, hanya dinonaktifkan;
 * - user tidak dapat mengubah role atau menonaktifkan akunnya sendiri;
 * - harus selalu tersisa minimal satu admin aktif (super admin tidak dihitung);
 * - perubahan role, status nonaktif, atau password memutus sesi user tersebut.
 */
class UserManagementService
{
    /**
     * @param  array{name: string, email: string, role: string, password: string}  $data
     */
    public function create(array $data): User
    {
        $user = new User;
        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $data['role'],
            'is_active' => true,
        ]);
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }

    /**
     * @param  array{name: string, email: string, role: string, is_active: bool, password?: ?string}  $data
     */
    public function update(User $actor, User $target, array $data): User
    {
        return DB::transaction(function () use ($actor, $target, $data) {
            $target = User::query()->lockForUpdate()->findOrFail($target->getKey());

            $newRole = $data['role'];
            $newIsActive = (bool) $data['is_active'];
            $roleChanged = $newRole !== $target->role;
            $deactivated = $target->is_active && ! $newIsActive;
            $passwordChanged = filled($data['password'] ?? null);

            if ($actor->is($target)) {
                if ($roleChanged) {
                    throw ValidationException::withMessages(['role' => 'Anda tidak dapat mengubah role akun Anda sendiri.']);
                }
                if (! $newIsActive) {
                    throw ValidationException::withMessages(['is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
                }
            }

            $losesActiveAdmin = $target->isAdmin() && $target->is_active
                && ($newRole !== User::ROLE_ADMIN || ! $newIsActive);

            if ($losesActiveAdmin && ! $this->hasOtherActiveAdmin($target)) {
                throw ValidationException::withMessages([
                    $roleChanged ? 'role' : 'is_active' => 'Harus tersisa minimal satu Admin aktif. Tunjuk Admin lain terlebih dahulu.',
                ]);
            }

            $target->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $newRole,
                'is_active' => $newIsActive,
            ]);

            if ($passwordChanged) {
                $target->password = $data['password'];
            }

            if ($target->isDirty('email')) {
                $target->email_verified_at = now();
            }

            $target->save();

            if (($roleChanged || $deactivated || $passwordChanged) && ! $actor->is($target)) {
                $this->terminateSessions($target);
            }

            return $target;
        });
    }

    private function hasOtherActiveAdmin(User $target): bool
    {
        return User::query()
            ->where('role', User::ROLE_ADMIN)
            ->where('is_active', true)
            ->whereKeyNot($target->getKey())
            ->exists();
    }

    /**
     * Memutus seluruh sesi dan token "ingat saya" milik user.
     */
    private function terminateSessions(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $user->getKey())
                ->delete();
        }
    }
}
