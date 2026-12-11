{{--
    Ranked list with relative bars. Expects: $rows (label, value, percent|null, bar), $empty (string).
--}}
<div class="utm-dash-list">
    @forelse ($rows as $row)
        <div class="utm-dash-list-item">
            <div class="utm-dash-list-row">
                <span class="utm-dash-list-label" title="{{ $row['label'] }}">{{ $row['label'] }}</span>
                <span class="utm-dash-list-value">
                    {{ number_format($row['value']) }}
                    @if ($row['percent'] !== null)
                        <span class="utm-dash-list-pct">{{ $row['percent'] }}%</span>
                    @endif
                </span>
            </div>
            <div class="utm-dash-track">
                <div class="utm-dash-fill" style="width: {{ min(100, $row['bar']) }}%"></div>
            </div>
        </div>
    @empty
        <p class="utm-dash-empty">{{ $empty }}</p>
    @endforelse
</div>
