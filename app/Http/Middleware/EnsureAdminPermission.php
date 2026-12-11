<?php

namespace App\Http\Middleware;

use App\Support\AdminAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menegakkan peta hak akses config/permissions.php untuk seluruh route admin.
 *
 * Fail-closed: route admin tanpa nama atau dengan resource yang tidak
 * terdaftar di peta akan ditolak.
 */
class EnsureAdminPermission
{
    public function handle(Request $request, Closure $next): Response
    {
        $routeName = (string) $request->route()?->getName();

        if (! AdminAccess::canAccessRoute($request->user(), $routeName)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
