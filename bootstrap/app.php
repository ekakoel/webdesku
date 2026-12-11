<?php

use App\Support\ErrorPage;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'identifyVillage' => \App\Http\Middleware\IdentifyVillage::class,
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'module' => \App\Http\Middleware\EnsureModuleEnabled::class,
            'admin.permission' => \App\Http\Middleware\EnsureAdminPermission::class,
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\EnsureUserIsActive::class,
            // Mengeluarkan sesi lain dengan rapi (redirect ke login, bukan 419)
            // setelah password user diubah/direset.
            \Illuminate\Session\Middleware\AuthenticateSession::class,
        ]);
        // Global agar halaman error (termasuk 404 route tidak dikenal) ikut mendapat header keamanan.
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Kode referensi yang sama dicatat di log dan ditampilkan di halaman 5xx.
        $exceptions->context(fn () => ['error_reference' => ErrorPage::reference()]);

        // Respons JSON yang aman: tanpa nama model/class (mis. "No query results
        // for model [App\Models\User]") dan tanpa detail exception.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->expectsJson() || config('app.debug')) {
                return null;
            }

            if ($e instanceof HttpExceptionInterface) {
                $code = $e->getStatusCode();

                return response()->json(
                    ['message' => ErrorPage::data($code, $e)['title']],
                    $code,
                    array_intersect_key($e->getHeaders(), array_flip(['Retry-After', 'Allow', 'X-RateLimit-Limit', 'X-RateLimit-Remaining']))
                );
            }

            if ($e instanceof ValidationException || $e instanceof AuthenticationException || $e instanceof HttpResponseException) {
                return null;
            }

            return response()->json([
                'message' => ErrorPage::data(500)['title'],
                'reference' => ErrorPage::reference(),
            ], 500);
        });
    })->create();
