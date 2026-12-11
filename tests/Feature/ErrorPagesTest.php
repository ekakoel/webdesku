<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Village;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'SQLSTATE password=RAHASIA-DB-123 at /var/www/app/Secret.php';

    protected function setUp(): void
    {
        parent::setUp();

        // Uji perilaku production: tidak ada detail teknis yang ditampilkan.
        config(['app.debug' => false]);

        Route::middleware('web')->group(function () {
            Route::get('/__test/abort/{code}', fn (int $code) => abort($code, self::SECRET));
            Route::get('/__test/crash', fn () => throw new RuntimeException(self::SECRET));
            Route::post('/__test/csrf', fn () => throw new TokenMismatchException(self::SECRET));
        });
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function statusProvider(): array
    {
        return [
            'kode 400' => [400, 'Permintaan Tidak Valid'],
            'kode 401' => [401, 'Perlu Masuk'],
            'kode 403' => [403, 'Akses Ditolak'],
            'kode 404' => [404, 'Halaman Tidak Ditemukan'],
            'kode 405' => [405, 'Metode Tidak Diizinkan'],
            'kode 408' => [408, 'Waktu Permintaan Habis'],
            'kode 410' => [410, 'Halaman Sudah Tidak Tersedia'],
            'kode 413' => [413, 'Berkas Terlalu Besar'],
            'kode 415' => [415, 'Jenis Berkas Tidak Didukung'],
            'kode 419' => [419, 'Sesi Telah Berakhir'],
            'kode 422' => [422, 'Data Tidak Dapat Diproses'],
            'kode 429' => [429, 'Terlalu Banyak Permintaan'],
            'kode 500' => [500, 'Terjadi Kesalahan Sistem'],
            'kode 502' => [502, 'Server Sedang Bermasalah'],
            'kode 503' => [503, 'Sedang Dalam Pemeliharaan'],
            'kode 504' => [504, 'Server Sedang Bermasalah'],
            '4xx fallback (418)' => [418, 'Permintaan Tidak Dapat Diproses'],
            '5xx fallback (507)' => [507, 'Terjadi Kesalahan Sistem'],
        ];
    }

    #[DataProvider('statusProvider')]
    public function test_each_status_renders_an_informative_page_without_leaking_details(int $code, string $title): void
    {
        $response = $this->get("/__test/abort/{$code}");

        $response->assertStatus($code)
            ->assertSee($title)
            ->assertSee("Kode {$code}")
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->assertNoTechnicalLeak($response->getContent());
    }

    public function test_unknown_url_shows_custom_404_with_village_identity_and_security_headers(): void
    {
        $this->createVillage();

        $response = $this->get('/halaman-yang-tidak-ada');

        $response->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('Desa Uji')
            ->assertSee(url('/'), false)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->assertHeaderMissing('X-Powered-By');

        $this->assertStringContainsString("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("object-src 'none'", $response->headers->get('Content-Security-Policy'));
    }

    public function test_security_headers_are_also_sent_on_normal_pages(): void
    {
        $this->createVillage();

        $this->get('/berita')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_hsts_is_only_sent_over_https_in_production(): void
    {
        $this->get('https://localhost/__test/abort/404')->assertHeaderMissing('Strict-Transport-Security');

        $this->app['env'] = 'production';
        $this->get('https://localhost/__test/abort/404')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        $this->get('http://localhost/__test/abort/404')->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_server_error_hides_exception_and_shows_reference_that_is_logged(): void
    {
        Log::spy();

        $response = $this->get('/__test/crash');

        $response->assertStatus(500)->assertSee('Terjadi Kesalahan Sistem');
        $this->assertNoTechnicalLeak($response->getContent());

        preg_match('/ERR-\d{6}-[A-Z0-9]{6}/', $response->getContent(), $matches);
        $this->assertNotEmpty($matches, 'Halaman 500 harus menampilkan kode referensi.');

        Log::shouldHaveReceived('error')->withArgs(
            fn ($message, $context) => ($context['error_reference'] ?? null) === $matches[0]
        )->once();
    }

    public function test_server_error_page_does_not_query_the_database(): void
    {
        $this->createVillage();
        \DB::enableQueryLog();
        \DB::flushQueryLog();

        $this->get('/__test/crash')->assertStatus(500)->assertSee('Pemerintah Desa');

        $this->assertSame([], \DB::getQueryLog());
    }

    public function test_csrf_token_mismatch_shows_session_expired_page_with_safe_back_link(): void
    {
        $response = $this->withHeader('Referer', 'https://phishing.example.com/login')->post('/__test/csrf');

        $response->assertStatus(419)
            ->assertSee('Sesi Telah Berakhir')
            ->assertSee('Kembali ke Formulir')
            ->assertDontSee('phishing.example.com');

        $this->assertNoTechnicalLeak($response->getContent());
    }

    public function test_forbidden_page_offers_admin_dashboard_to_panel_users(): void
    {
        $aparat = User::factory()->create(['role' => 'aparat']);

        $this->actingAs($aparat)
            ->get(route('admin.users.index'))
            ->assertForbidden()
            ->assertSee('Akses Ditolak')
            ->assertSee(route('admin.dashboard'), false)
            ->assertDontSee('Anda tidak memiliki akses ke halaman ini.');
    }

    public function test_json_errors_do_not_leak_model_names_or_exception_messages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $notFound = $this->actingAs($admin)->getJson('/admin/agendas/999999/edit');
        $notFound->assertNotFound()->assertExactJson(['message' => 'Halaman Tidak Ditemukan']);
        $this->assertStringNotContainsString('App\\\\Models', $notFound->getContent());

        $crash = $this->getJson('/__test/crash');
        $crash->assertStatus(500)->assertJsonPath('message', 'Terjadi Kesalahan Sistem');
        $this->assertMatchesRegularExpression('/^ERR-\d{6}-[A-Z0-9]{6}$/', $crash->json('reference'));
        $this->assertStringNotContainsString('RAHASIA', $crash->getContent());

        $this->getJson('/__test/abort/403')->assertForbidden()->assertExactJson(['message' => 'Akses Ditolak']);
    }

    public function test_validation_errors_keep_their_field_messages_in_json(): void
    {
        $this->createVillage();

        $this->postJson(route('complaints.store'), [])
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors']);
    }

    public function test_debug_mode_is_forced_off_in_production(): void
    {
        config(['app.debug' => true]);
        $this->app['env'] = 'production';

        (new AppServiceProvider($this->app))->register();

        $this->assertFalse(config('app.debug'));
    }

    public function test_debug_mode_is_left_alone_outside_production(): void
    {
        config(['app.debug' => true]);
        $this->app['env'] = 'local';

        (new AppServiceProvider($this->app))->register();

        $this->assertTrue(config('app.debug'));
    }

    public function test_ticket_lookup_is_rate_limited_to_prevent_ticket_guessing(): void
    {
        $this->createVillage();

        for ($i = 1; $i <= 10; $i++) {
            $this->get(route('complaints.status', ['ticket' => "ADU-261211-TEBAK{$i}"]))->assertOk();
        }

        $this->get(route('complaints.status', ['ticket' => 'ADU-261211-TEBAKX']))
            ->assertStatus(429)
            ->assertSee('Terlalu Banyak Permintaan')
            ->assertSee('Silakan coba lagi dalam')
            ->assertHeader('Retry-After');

        // Membuka formulir cek status tanpa tiket tidak dihitung/dibatasi.
        $this->get(route('complaints.status'))->assertOk();
    }

    public function test_public_submissions_are_rate_limited(): void
    {
        $this->createVillage();

        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('complaints.store'), [])->assertStatus(302);
        }

        $this->post(route('complaints.store'), [])->assertStatus(429);
    }

    public function test_public_exports_are_rate_limited(): void
    {
        $limiter = app(\Illuminate\Cache\RateLimiter::class);
        $key = md5('public-exports'.'export:127.0.0.1');

        for ($i = 0; $i < 10; $i++) {
            $limiter->hit($key);
        }

        $this->get(route('statistik.pdf'))->assertStatus(429)->assertSee('Terlalu Banyak Permintaan');
    }

    private function assertNoTechnicalLeak(string $html): void
    {
        foreach (['RAHASIA', 'SQLSTATE', 'Secret.php', 'RuntimeException', 'Symfony', 'vendor/laravel', 'Stack trace', 'Whoops'] as $needle) {
            $this->assertStringNotContainsString($needle, $html, "Halaman error membocorkan: {$needle}");
        }
    }

    private function createVillage(): Village
    {
        return Village::query()->create([
            'name' => 'Desa Uji',
            'slug' => 'desa-uji',
            'district' => 'Kecamatan Uji',
            'city' => 'Kabupaten Uji',
            'province' => 'Bali',
            'address' => 'Jl. Uji',
        ]);
    }
}
