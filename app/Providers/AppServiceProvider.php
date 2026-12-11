<?php

namespace App\Providers;

use App\Models\RelatedLink;
use App\Models\User;
use App\Support\AdminAccess;
use App\Support\ModuleManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Pengaman: mode debug menampilkan stack trace, query, dan potongan
        // konfigurasi kepada pengunjung. Di production selalu dimatikan meski
        // APP_DEBUG=true terbawa dari lingkungan lokal.
        if ($this->app->environment('production') && config('app.debug')) {
            config(['app.debug' => false]);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        // Hak akses panel admin bersumber dari config/permissions.php.
        Gate::define('access-admin-route', fn (User $user, string $routeName) => AdminAccess::canAccessRoute($user, $routeName));
        Gate::define('delete-records', fn (User $user) => AdminAccess::canDelete($user));
        Gate::define('manage-users', fn (User $user) => AdminAccess::canAccessResource($user, 'users'));

        View::composer('web.*', function ($view): void {
            $view->with('moduleStates', [
                'services' => ModuleManager::isEnabled('services'),
                'complaints' => ModuleManager::isEnabled('complaints'),
                'news' => ModuleManager::isEnabled('news'),
                'agendas' => ModuleManager::isEnabled('agendas'),
                'announcements' => ModuleManager::isEnabled('announcements'),
                'galleries' => ModuleManager::isEnabled('galleries'),
                'transparency' => ModuleManager::isEnabled('transparency'),
                'infographics' => ModuleManager::isEnabled('infographics'),
                'profile' => ModuleManager::isEnabled('profile'),
                'regulations' => ModuleManager::isEnabled('regulations'),
            ]);
        });

        View::composer('layouts.partials.navbar', function ($view): void {
            $view->with('relatedLinks', RelatedLink::forNavigation());
        });
    }

    /**
     * Pembatasan laju untuk endpoint publik yang rawan disalahgunakan.
     * Saat batas terlampaui, pengunjung melihat halaman 429.
     */
    private function configureRateLimiting(): void
    {
        // Formulir publik (pengaduan, pengajuan layanan): cegah spam/banjir data.
        RateLimiter::for('public-submissions', fn (Request $request) => [
            Limit::perMinute(5)->by('submit-min:'.$request->ip()),
            Limit::perDay(30)->by('submit-day:'.$request->ip()),
        ]);

        // Cek status tiket: cegah penebakan kode tiket untuk mengintip data warga.
        RateLimiter::for('ticket-lookups', function (Request $request) {
            if ($request->routeIs('complaints.status', 'services.status') && blank($request->query('ticket'))) {
                return Limit::none();
            }

            return [
                Limit::perMinute(10)->by('lookup-min:'.$request->ip()),
                Limit::perHour(60)->by('lookup-hour:'.$request->ip()),
            ];
        });

        // Unduhan PDF/Excel: proses berat, cegah pemakaian berulang untuk membebani server.
        RateLimiter::for('public-exports', fn (Request $request) => Limit::perMinute(10)->by('export:'.$request->ip()));

        // Lupa/reset password: cegah spam email dan percobaan token.
        RateLimiter::for('auth-recovery', fn (Request $request) => Limit::perMinute(5)->by('recovery:'.$request->ip()));
    }
}
