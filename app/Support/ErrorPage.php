<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Menyiapkan data halaman error yang informatif namun aman.
 *
 * Prinsip keamanan:
 * - pesan exception TIDAK PERNAH ditampilkan (dapat berisi nama model, query,
 *   path file, atau data sensitif); hanya teks statis per kode status;
 * - halaman 5xx tidak melakukan query database (database bisa jadi penyebab
 *   error) dan tidak bergantung pada Vite/CDN;
 * - error 5xx diberi kode referensi acak yang juga dicatat di log, agar
 *   operator dapat melacak masalah tanpa membuka detail teknis ke publik.
 */
class ErrorPage
{
    private const REFERENCE_ATTRIBUTE = '_error_reference';

    /**
     * @return array{code: int, title: string, message: string, hint: string, actions: list<array{label: string, url: string, primary: bool}>, site_name: string, logo_url: string, reference: ?string, retry_after: ?int, show_back: bool}
     */
    public static function data(int $code, ?Throwable $exception = null): array
    {
        $content = self::content($code);
        $isServerError = $code >= 500;

        return [
            'code' => $code,
            'title' => $content['title'],
            'message' => $content['message'],
            'hint' => $content['hint'],
            'actions' => self::actions($code),
            'site_name' => self::siteName($isServerError),
            'logo_url' => self::logoUrl(),
            'reference' => $isServerError && $code !== 503 ? self::reference() : null,
            'retry_after' => $code === 429 ? self::retryAfter($exception) : null,
            'show_back' => ! in_array($code, [401, 419, 503], true),
        ];
    }

    /**
     * Kode referensi unik per request, dipakai bersama oleh log dan halaman.
     */
    public static function reference(): string
    {
        $request = request();
        $reference = $request->attributes->get(self::REFERENCE_ATTRIBUTE);

        if (! is_string($reference)) {
            $reference = 'ERR-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
            $request->attributes->set(self::REFERENCE_ATTRIBUTE, $reference);
        }

        return $reference;
    }

    public static function statusCode(?Throwable $exception, int $fallback): int
    {
        return $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : $fallback;
    }

    /**
     * @return array{title: string, message: string, hint: string}
     */
    private static function content(int $code): array
    {
        return match ($code) {
            400 => [
                'title' => 'Permintaan Tidak Valid',
                'message' => 'Permintaan yang dikirim tidak dapat diproses karena formatnya tidak sesuai.',
                'hint' => 'Periksa kembali alamat atau isian formulir, lalu coba lagi.',
            ],
            401 => [
                'title' => 'Perlu Masuk',
                'message' => 'Halaman ini hanya dapat diakses setelah Anda masuk ke akun.',
                'hint' => 'Silakan masuk menggunakan akun yang telah diberikan oleh admin desa.',
            ],
            402 => [
                'title' => 'Akses Belum Tersedia',
                'message' => 'Layanan ini belum dapat digunakan saat ini.',
                'hint' => 'Hubungi kantor desa untuk informasi lebih lanjut.',
            ],
            403 => [
                'title' => 'Akses Ditolak',
                'message' => 'Anda tidak memiliki izin untuk membuka halaman atau menjalankan tindakan ini.',
                'hint' => 'Jika Anda merasa seharusnya memiliki akses, hubungi admin desa.',
            ],
            404 => [
                'title' => 'Halaman Tidak Ditemukan',
                'message' => 'Halaman yang Anda cari tidak tersedia, sudah dipindahkan, atau alamatnya salah ketik.',
                'hint' => 'Periksa kembali alamat halaman atau mulai dari beranda.',
            ],
            405 => [
                'title' => 'Metode Tidak Diizinkan',
                'message' => 'Cara akses yang digunakan tidak didukung untuk halaman ini.',
                'hint' => 'Buka halaman melalui menu atau tautan yang tersedia di website.',
            ],
            408 => [
                'title' => 'Waktu Permintaan Habis',
                'message' => 'Permintaan memerlukan waktu terlalu lama sehingga dihentikan.',
                'hint' => 'Periksa koneksi internet Anda, lalu coba lagi.',
            ],
            410 => [
                'title' => 'Halaman Sudah Tidak Tersedia',
                'message' => 'Konten ini telah dihapus secara permanen.',
                'hint' => 'Silakan cari informasi terbaru melalui beranda.',
            ],
            413 => [
                'title' => 'Berkas Terlalu Besar',
                'message' => 'Ukuran data atau berkas yang diunggah melebihi batas yang diizinkan.',
                'hint' => 'Perkecil ukuran berkas (misalnya kompres foto/PDF), lalu unggah kembali.',
            ],
            415 => [
                'title' => 'Jenis Berkas Tidak Didukung',
                'message' => 'Format data atau berkas yang dikirim tidak didukung.',
                'hint' => 'Gunakan format berkas yang tercantum pada formulir.',
            ],
            419 => [
                'title' => 'Sesi Telah Berakhir',
                'message' => 'Halaman terlalu lama dibiarkan terbuka sehingga sesi keamanan berakhir.',
                'hint' => 'Muat ulang halaman, lalu kirim ulang formulir Anda.',
            ],
            422 => [
                'title' => 'Data Tidak Dapat Diproses',
                'message' => 'Data yang dikirim belum memenuhi ketentuan.',
                'hint' => 'Periksa kembali isian formulir, lalu coba lagi.',
            ],
            429 => [
                'title' => 'Terlalu Banyak Permintaan',
                'message' => 'Anda mengirim terlalu banyak permintaan dalam waktu singkat. Untuk keamanan, akses dibatasi sementara.',
                'hint' => 'Tunggu sebentar, lalu coba lagi.',
            ],
            500 => [
                'title' => 'Terjadi Kesalahan Sistem',
                'message' => 'Maaf, terjadi kendala pada sistem saat memproses permintaan Anda.',
                'hint' => 'Tim pengelola telah dicatatkan otomatis. Coba lagi beberapa saat lagi.',
            ],
            502, 504 => [
                'title' => 'Server Sedang Bermasalah',
                'message' => 'Server tidak dapat menyelesaikan permintaan saat ini.',
                'hint' => 'Coba lagi beberapa saat lagi.',
            ],
            503 => [
                'title' => 'Sedang Dalam Pemeliharaan',
                'message' => 'Website sedang diperbarui untuk meningkatkan layanan.',
                'hint' => 'Silakan kembali beberapa saat lagi. Terima kasih atas kesabaran Anda.',
            ],
            default => $code >= 500
                ? [
                    'title' => 'Terjadi Kesalahan Sistem',
                    'message' => 'Maaf, terjadi kendala pada sistem saat memproses permintaan Anda.',
                    'hint' => 'Coba lagi beberapa saat lagi.',
                ]
                : [
                    'title' => 'Permintaan Tidak Dapat Diproses',
                    'message' => 'Permintaan Anda tidak dapat diproses.',
                    'hint' => 'Periksa kembali alamat atau isian formulir, lalu coba lagi.',
                ],
        };
    }

    /**
     * @return list<array{label: string, url: string, primary: bool}>
     */
    private static function actions(int $code): array
    {
        $actions = [];

        if (in_array($code, [401, 419], true) && Route::has('login') && ! self::isAuthenticated()) {
            $actions[] = ['label' => 'Masuk', 'url' => route('login'), 'primary' => true];
        }

        if ($code === 419) {
            $actions[] = ['label' => 'Kembali ke Formulir', 'url' => self::safePreviousUrl(), 'primary' => $actions === []];
        }

        if ($code === 403 && self::canOpenAdminPanel() && Route::has('admin.dashboard')) {
            $actions[] = ['label' => 'Dashboard Admin', 'url' => route('admin.dashboard'), 'primary' => true];
        }

        if ($code !== 503) {
            $actions[] = ['label' => 'Ke Beranda', 'url' => url('/'), 'primary' => $actions === []];
        }

        if ($code < 500 && $code !== 401 && Route::has('kontak')) {
            $actions[] = ['label' => 'Hubungi Desa', 'url' => route('kontak'), 'primary' => false];
        }

        return $actions;
    }

    /**
     * Nama desa. Halaman 5xx tidak melakukan query baru ke database.
     */
    private static function siteName(bool $avoidDatabase): string
    {
        if (app()->bound('currentVillage')) {
            return rescue(fn () => VillageIdentity::name(app('currentVillage')), 'Pemerintah Desa', false);
        }

        if ($avoidDatabase) {
            return 'Pemerintah Desa';
        }

        return rescue(fn () => VillageIdentity::name(), 'Pemerintah Desa', false);
    }

    private static function logoUrl(): string
    {
        $fallback = asset('icons/icon_desa.png');

        if (! app()->bound('currentVillage')) {
            return $fallback;
        }

        return rescue(fn () => app('currentVillage')?->logo_url ?: $fallback, $fallback, false);
    }

    /**
     * URL sebelumnya hanya bila berasal dari host website ini, untuk mencegah
     * open redirect melalui header Referer yang dimanipulasi.
     */
    private static function safePreviousUrl(): string
    {
        $home = url('/');
        $previous = (string) rescue(fn () => url()->previous($home), $home, false);

        $sameHost = parse_url($previous, PHP_URL_HOST) === request()->getHost()
            && in_array(parse_url($previous, PHP_URL_SCHEME), ['http', 'https'], true);

        return $sameHost ? $previous : $home;
    }

    private static function retryAfter(?Throwable $exception): ?int
    {
        if (! $exception instanceof HttpExceptionInterface) {
            return null;
        }

        $value = $exception->getHeaders()['Retry-After'] ?? null;

        return is_numeric($value) ? max(1, (int) $value) : null;
    }

    private static function isAuthenticated(): bool
    {
        return rescue(fn () => auth()->check(), false, false);
    }

    private static function canOpenAdminPanel(): bool
    {
        return rescue(fn () => (bool) auth()->user()?->canAccessAdminPanel(), false, false);
    }
}
