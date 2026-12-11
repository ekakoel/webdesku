<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk seluruh respons, termasuk halaman error.
 *
 * CSP sengaja hanya memakai direktif yang tidak membatasi script/style
 * (frame-ancestors, base-uri, object-src, form-action) karena halaman publik
 * masih memakai inline script, CDN, dan embed peta. Direktif tersebut sudah
 * menutup clickjacking, injeksi <base>, plugin berbahaya, dan formulir yang
 * dikirim ke domain lain.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        if (! $headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', "frame-ancestors 'self'; base-uri 'self'; object-src 'none'; form-action 'self'");
        }

        // HSTS hanya bila koneksi sudah HTTPS di production, agar tidak
        // mengunci browser ke HTTPS pada lingkungan lokal/staging tanpa sertifikat.
        if ($request->isSecure() && app()->isProduction()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        $headers->remove('X-Powered-By');
        if (! app()->runningInConsole() && ! headers_sent()) {
            header_remove('X-Powered-By');
        }

        return $response;
    }
}
