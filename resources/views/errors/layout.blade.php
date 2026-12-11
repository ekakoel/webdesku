{{--
    Halaman error mandiri: tidak memakai Vite, CDN, maupun layout publik
    (navbar/footer melakukan query database) agar tetap tampil saat aset
    belum di-build atau database bermasalah. Pesan exception tidak pernah
    ditampilkan; seluruh teks berasal dari App\Support\ErrorPage.
--}}
@php
    $page = \App\Support\ErrorPage::data((int) $code, $exception ?? null);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $page['code'] }} {{ $page['title'] }} | {{ $page['site_name'] }}</title>
    <link rel="icon" type="image/png" href="{{ $page['logo_url'] }}">
    <style>
        :root {
            --bg: #f1f5f9;
            --card: #ffffff;
            --text: #0f172a;
            --muted: #475569;
            --border: #e2e8f0;
            --accent: #1d4ed8;
            --accent-hover: #1e40af;
            --accent-soft: #dbeafe;
            --warn-soft: #fef3c7;
            --warn: #92400e;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #0b1220;
                --card: #111a2e;
                --text: #e2e8f0;
                --muted: #94a3b8;
                --border: #1e293b;
                --accent: #3b82f6;
                --accent-hover: #2563eb;
                --accent-soft: #172554;
                --warn-soft: #422006;
                --warn: #fcd34d;
            }
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            background: var(--bg);
            color: var(--text);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            line-height: 1.6;
        }
        .error-card {
            width: 100%;
            max-width: 560px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 32px 28px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            text-align: center;
        }
        .error-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 24px;
            color: var(--muted);
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
        }
        .error-brand img { width: 32px; height: 32px; object-fit: contain; }
        .error-code {
            display: inline-block;
            margin: 0 0 8px;
            padding: 4px 14px;
            border-radius: 999px;
            background: var(--accent-soft);
            color: var(--accent);
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.08em;
        }
        .error-icon { width: 72px; height: 72px; margin: 8px auto 12px; color: var(--accent); }
        h1 { margin: 0 0 12px; font-size: 26px; line-height: 1.3; }
        .error-message { margin: 0 0 8px; color: var(--text); }
        .error-hint { margin: 0 0 20px; color: var(--muted); font-size: 15px; }
        .error-notice {
            margin: 0 0 20px;
            padding: 12px 14px;
            border-radius: 10px;
            background: var(--warn-soft);
            color: var(--warn);
            font-size: 14px;
        }
        .error-reference {
            margin: 0 0 20px;
            padding: 12px 14px;
            border: 1px dashed var(--border);
            border-radius: 10px;
            color: var(--muted);
            font-size: 14px;
        }
        .error-reference code {
            display: block;
            margin-top: 4px;
            color: var(--text);
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 0.04em;
            user-select: all;
        }
        .error-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; }
        .error-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 10px 18px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: transparent;
            color: var(--text);
            font: inherit;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .error-btn:hover { border-color: var(--accent); color: var(--accent); }
        .error-btn--primary { background: var(--accent); border-color: var(--accent); color: #fff; }
        .error-btn--primary:hover { background: var(--accent-hover); border-color: var(--accent-hover); color: #fff; }
        .error-btn:focus-visible { outline: 3px solid var(--accent-soft); outline-offset: 2px; }
        .error-footer { margin-top: 24px; color: var(--muted); font-size: 13px; }
        @media (max-width: 480px) {
            .error-card { padding: 24px 18px; }
            h1 { font-size: 22px; }
            .error-btn { flex: 1 1 100%; }
        }
    </style>
</head>
<body>
    <main class="error-card" role="main" aria-labelledby="error-title">
        <a class="error-brand" href="{{ url('/') }}">
            <img src="{{ $page['logo_url'] }}" alt="" width="32" height="32">
            <span>{{ $page['site_name'] }}</span>
        </a>

        <div>
            <span class="error-code">Kode {{ $page['code'] }}</span>
        </div>

        <svg class="error-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            @if ($page['code'] === 503)
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437 1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008Z" />
            @elseif (in_array($page['code'], [401, 403, 419], true))
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
            @elseif ($page['code'] === 429)
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            @elseif ($page['code'] >= 500)
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
            @else
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
            @endif
        </svg>

        <h1 id="error-title">{{ $page['title'] }}</h1>
        <p class="error-message">{{ $page['message'] }}</p>
        <p class="error-hint">{{ $page['hint'] }}</p>

        @if ($page['retry_after'])
            <p class="error-notice" role="status">
                Silakan coba lagi dalam
                <strong>{{ $page['retry_after'] >= 60 ? ceil($page['retry_after'] / 60).' menit' : $page['retry_after'].' detik' }}</strong>.
            </p>
        @endif

        @if ($page['reference'])
            <p class="error-reference">
                Jika masalah berlanjut, sampaikan kode berikut kepada pengelola website:
                <code>{{ $page['reference'] }}</code>
            </p>
        @endif

        <div class="error-actions">
            @foreach ($page['actions'] as $action)
                <a href="{{ $action['url'] }}" @class(['error-btn', 'error-btn--primary' => $action['primary']])>{{ $action['label'] }}</a>
            @endforeach
            @if ($page['show_back'])
                <button type="button" class="error-btn" onclick="history.length > 1 ? history.back() : (window.location.href = '{{ url('/') }}')">Kembali</button>
            @endif
        </div>

        <p class="error-footer">&copy; {{ date('Y') }} {{ $page['site_name'] }}</p>
    </main>
</body>
</html>
