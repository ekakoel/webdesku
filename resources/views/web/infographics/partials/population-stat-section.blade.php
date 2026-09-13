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
                <thead><tr><th>{{ $labelColumn }}</th><th>Nilai</th></tr></thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr><td>{{ $row->label }}</td><td>{{ number_format((int) $row->value, 0, ',', '.') }}{{ $row->unit ? ' '.$row->unit : '' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</article>
