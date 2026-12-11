<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Membaca peta hak akses config/permissions.php.
 *
 * Dipakai bersama oleh middleware EnsureAdminPermission, Gate, navigasi admin,
 * dan dasbor agar aturan akses hanya didefinisikan di satu tempat.
 */
class AdminAccess
{
    public static function resourceFromRoute(string $routeName): ?string
    {
        if (! Str::startsWith($routeName, 'admin.')) {
            return null;
        }

        $resource = Str::before(Str::after($routeName, 'admin.'), '.');

        return $resource === '' ? null : $resource;
    }

    public static function canAccessResource(?User $user, string $resource): bool
    {
        if (! $user || ! $user->canAccessAdminPanel()) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        $roles = config("permissions.resources.{$resource}");

        return is_array($roles) && in_array($user->role, $roles, true);
    }

    public static function canAccessRoute(?User $user, string $routeName): bool
    {
        $resource = self::resourceFromRoute($routeName);

        if ($resource === null || ! self::canAccessResource($user, $resource)) {
            return false;
        }

        return ! self::isDeleteRoute($routeName) || self::canDelete($user);
    }

    public static function canDelete(?User $user): bool
    {
        if (! $user || ! $user->canAccessAdminPanel()) {
            return false;
        }

        return $user->isSuperAdmin() || in_array($user->role, config('permissions.delete', []), true);
    }

    public static function isDeleteRoute(string $routeName): bool
    {
        return Str::endsWith($routeName, '.destroy');
    }
}
