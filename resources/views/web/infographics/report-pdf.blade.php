<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 18px 22px; }
        body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 9px; }
        h1 { color: #1f4e78; font-size: 18px; margin: 0 0 3px; }
        h2 { color: #1f4e78; font-size: 13px; margin: 18px 0 8px; border-bottom: 1px solid #9dc3e6; padding-bottom: 3px; }
        h3 { color: #1f4e78; font-size: 10px; margin: 12px 0 4px; }
        p { margin: 0 0 3px; }
        table { border-collapse: collapse; width: 100%; margin: 0 0 9px; }
        th, td { border: 1px solid #d9e2f3; padding: 4px; vertical-align: top; }
        th { background: #70ad47; color: #fff; font-weight: bold; }
        .meta { color: #4b5563; }
        .empty { color: #6b7280; font-style: italic; }
        .page-break { page-break-before: always; }
    </style>
</head>
<body>
    <h1>Data Desa</h1>
    <p><strong>{{ $report['village']?->name ?? 'Pemerintah Desa' }}</strong></p>
    <p class="meta">Dicetak: {{ $report['generated_at']->translatedFormat('d F Y H:i') }}@if ($report['filters']['year']) | Filter tahun: {{ $report['filters']['year'] }}@endif</p>

    @foreach ($report['sections'] as $index => $section)
        <section @class(['page-break' => $index > 0])>
            <h2>{{ $section['title'] }}</h2>
            @foreach ($section['tables'] as $table)
                <h3>{{ $table['title'] }}</h3>
                @if ($table['rows'] === [])
                    <p class="empty">Data belum tersedia untuk pilihan ini.</p>
                @else
                    <table>
                        <thead>
                            <tr>
                                @foreach ($table['headers'] as $header)
                                    <th>{{ $header }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($table['rows'] as $row)
                                <tr>
                                    @foreach ($row as $value)
                                        <td>{{ $value === null || $value === '' ? '—' : $value }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            @endforeach
        </section>
    @endforeach
</body>
</html>
