<article class="section-card population-table-card">
    <div class="population-chart-card__head">
        <h3>{{ $title }}</h3>
        <small>Data {{ $year ?? '-' }}</small>
    </div>
    @if ($rows->isEmpty())
        <p class="population-category-card__empty">{{ $emptyMessage }}</p>
    @else
        <div class="population-table-wrap">
            <table>
                <thead><tr><th>{{ $labelColumn }}</th><th>Laki-laki</th><th>Perempuan</th><th>Total</th></tr></thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr><td>{{ $row['label'] }}</td><td>{{ number_format($row['male'], 0, ',', '.') }}</td><td>{{ number_format($row['female'], 0, ',', '.') }}</td><td>{{ number_format($row['total'], 0, ',', '.') }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</article>
