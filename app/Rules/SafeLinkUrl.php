<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Hanya menerima path internal ("/berita") atau URL absolut http/https.
 * Menolak skema berbahaya (javascript:, data:, vbscript:, ...) dan
 * URL protocol-relative ("//domain.com").
 */
class SafeLinkUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $url = (string) $value;
        $message = 'Link tujuan harus diawali "/" untuk halaman website ini, atau "https://" / "http://" untuk website lain.';

        if ($url === '' || preg_match('/[\s\x00-\x1F\x7F\\\\]/', $url)) {
            $fail($message);

            return;
        }

        if (str_starts_with($url, '/')) {
            if (str_starts_with($url, '//')) {
                $fail($message);
            }

            return;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = parse_url($url, PHP_URL_HOST);

        if (! in_array($scheme, ['http', 'https'], true) || ! $host || filter_var($url, FILTER_VALIDATE_URL) === false) {
            $fail($message);
        }
    }
}
