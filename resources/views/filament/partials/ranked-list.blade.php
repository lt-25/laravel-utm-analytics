{{--
    Ranked list with relative bars.
    Expects: $rows (label, value, percent|null, bar), $empty (string).
    Optional Filament-only drill-down: $filterable (bool), $activeFilterLabel (?string).
--}}
@php
    $filterable = $filterable ?? false;
    $activeFilterLabel = $activeFilterLabel ?? null;
@endphp
<div class="utm-dash-list">
    @forelse ($rows as $row)
        @php
            $isActive = $filterable && $activeFilterLabel !== null && $activeFilterLabel === $row['label'];
        @endphp
        <div @class([
            'utm-dash-list-item',
            'utm-dash-list-item--filterable' => $filterable,
            'utm-dash-list-item--active' => $isActive,
        ])>
            <div class="utm-dash-list-row">
                <span class="utm-dash-list-label" title="{{ $row['label'] }}">{{ $row['label'] }}</span>
                <span class="utm-dash-list-value">
                    @if ($filterable)
                        <button
                            type="button"
                            class="utm-dash-filter-btn"
                            wire:click="applyUtmFilter({{ \Illuminate\Support\Js::from($row['label']) }})"
                            title="Filter dashboard by {{ $row['label'] }}"
                            aria-label="Filter dashboard by {{ $row['label'] }}"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path d="M12.232 4.232a2.5 2.5 0 0 1 3.536 3.536l-1.225 1.224a.75.75 0 0 0 1.061 1.06l1.224-1.224a4 4 0 0 0-5.656-5.656l-3 3a4 4 0 0 0 .225 5.865.75.75 0 0 0 .977-1.138 2.5 2.5 0 0 1-.142-3.667l3-3Z" />
                                <path d="M11.603 7.963a.75.75 0 0 0-.977 1.138 2.5 2.5 0 0 1 .142 3.667l-3 3a2.5 2.5 0 0 1-3.536-3.536l1.225-1.224a.75.75 0 0 0-1.061-1.06l-1.224 1.224a4 4 0 1 0 5.656 5.656l3-3a4 4 0 0 0-.225-5.865Z" />
                            </svg>
                        </button>
                    @endif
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
