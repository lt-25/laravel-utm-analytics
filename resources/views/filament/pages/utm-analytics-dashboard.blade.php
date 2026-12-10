<x-filament-panels::page>
    <style>
        .utm-dash {
            --utm-card-bg: #ffffff;
            --utm-card-border: #e5e7eb;
            --utm-text: #111827;
            --utm-text-secondary: #374151;
            --utm-text-muted: #6b7280;
            --utm-text-subtle: #9ca3af;
            --utm-input-bg: #ffffff;
            --utm-input-border: #d1d5db;
            --utm-track-bg: #f3f4f6;
            --utm-divider: #f3f4f6;
            --utm-accent: #10b981;
            --utm-accent-text: #059669;
            --utm-accent-bar: rgba(16, 185, 129, 0.85);
            --utm-accent-bar-hover: #34d399;
            --utm-danger: #f43f5e;
            --utm-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);

            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            color: var(--utm-text);
        }

        .dark .utm-dash {
            --utm-card-bg: #18181b;
            --utm-card-border: rgba(255, 255, 255, 0.1);
            --utm-text: #ffffff;
            --utm-text-secondary: #e4e4e7;
            --utm-text-muted: #a1a1aa;
            --utm-text-subtle: #71717a;
            --utm-input-bg: #27272a;
            --utm-input-border: rgba(255, 255, 255, 0.12);
            --utm-track-bg: #27272a;
            --utm-divider: rgba(255, 255, 255, 0.06);
            --utm-accent: #10b981;
            --utm-accent-text: #34d399;
            --utm-accent-bar: rgba(16, 185, 129, 0.8);
            --utm-accent-bar-hover: #34d399;
            --utm-danger: #fb7185;
            --utm-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.25);
        }

        .utm-dash-card {
            background-color: var(--utm-card-bg);
            border: 1px solid var(--utm-card-border);
            border-radius: 0.75rem;
            box-shadow: var(--utm-shadow);
            padding: 1.25rem;
        }

        .utm-dash-filter-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 1rem 1.25rem;
        }

        .utm-dash-filter-controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.75rem;
        }

        .utm-dash-input {
            background-color: var(--utm-input-bg);
            border: 1px solid var(--utm-input-border);
            border-radius: 0.5rem;
            color: var(--utm-text);
            font-size: 0.875rem;
            font-weight: 500;
            line-height: 1.25rem;
            padding: 0.5rem 0.75rem;
            outline: none;
        }

        .utm-dash-input:focus {
            border-color: var(--utm-accent);
            box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.2);
        }

        .utm-dash-date-range {
            font-size: 0.75rem;
            color: var(--utm-text-muted);
        }

        .utm-dash-kpis {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1rem;
        }

        @media (min-width: 640px) {
            .utm-dash-kpis {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (min-width: 1024px) {
            .utm-dash-kpis {
                grid-template-columns: repeat(5, minmax(0, 1fr));
            }
        }

        .utm-dash-kpi-card {
            padding: 1rem 1.125rem;
        }

        .utm-dash-kpi-label {
            font-size: 0.75rem;
            font-weight: 500;
            color: var(--utm-text-muted);
        }

        .utm-dash-kpi-row {
            display: flex;
            align-items: baseline;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .utm-dash-kpi-value {
            font-size: 1.5rem;
            font-weight: 700;
            line-height: 2rem;
            color: var(--utm-text);
        }

        .utm-dash-change {
            font-size: 0.75rem;
            font-weight: 600;
        }

        .utm-dash-change--pos {
            color: var(--utm-accent);
        }

        .utm-dash-change--neg {
            color: var(--utm-danger);
        }

        .utm-dash-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        .utm-dash-card-title {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--utm-text);
            margin: 0;
        }

        .utm-dash-tabs {
            display: flex;
            align-items: center;
            gap: 0.875rem;
            font-size: 0.875rem;
        }

        .utm-dash-tab {
            background: transparent;
            border: 0;
            padding: 0;
            cursor: pointer;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--utm-text-subtle);
            transition: color 150ms ease;
        }

        .utm-dash-tab:hover {
            color: var(--utm-text-secondary);
        }

        .utm-dash-tab--active {
            color: var(--utm-text);
            font-weight: 600;
        }

        .utm-dash-link {
            background: transparent;
            border: 0;
            padding: 0;
            cursor: pointer;
            font-size: 0.75rem;
            font-weight: 500;
            color: var(--utm-accent-text);
        }

        .utm-dash-link:hover {
            text-decoration: underline;
        }

        .utm-dash-chart {
            display: flex;
            align-items: flex-end;
            gap: 4px;
            height: 11rem;
            overflow-x: auto;
            padding-top: 1rem;
        }

        .utm-dash-bar-col {
            flex: 1 1 0%;
            min-width: 6px;
            height: 100%;
            display: flex;
            align-items: flex-end;
        }

        .utm-dash-bar {
            width: 100%;
            border-radius: 0.25rem 0.25rem 0 0;
            background-color: var(--utm-accent-bar);
            transition: background-color 150ms ease;
        }

        .utm-dash-bar-col:hover .utm-dash-bar {
            background-color: var(--utm-accent-bar-hover);
        }

        .utm-dash-chart-axis {
            display: flex;
            justify-content: space-between;
            margin-top: 0.5rem;
            font-size: 0.6875rem;
            color: var(--utm-text-subtle);
        }

        .utm-dash-grid-2 {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1.5rem;
        }

        @media (min-width: 1024px) {
            .utm-dash-grid-2 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        .utm-dash-list {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .utm-dash-list-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            font-size: 0.875rem;
        }

        .utm-dash-list-label {
            color: var(--utm-text-secondary);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .utm-dash-list-value {
            font-weight: 500;
            color: var(--utm-text);
            white-space: nowrap;
        }

        .utm-dash-list-pct {
            margin-left: 0.375rem;
            font-size: 0.75rem;
            color: var(--utm-text-subtle);
        }

        .utm-dash-track {
            margin-top: 0.375rem;
            height: 0.25rem;
            width: 100%;
            border-radius: 9999px;
            background-color: var(--utm-track-bg);
            overflow: hidden;
        }

        .utm-dash-fill {
            height: 100%;
            border-radius: 9999px;
            background-color: var(--utm-accent);
        }

        .utm-dash-empty {
            padding: 2rem 0;
            text-align: center;
            font-size: 0.875rem;
            color: var(--utm-text-subtle);
            margin: 0;
        }

        .utm-dash-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 50;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: rgba(0, 0, 0, 0.6);
            padding: 1rem;
        }

        .utm-dash-modal {
            width: 100%;
            max-width: 48rem;
            max-height: 85vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            background-color: var(--utm-card-bg);
            border: 1px solid var(--utm-card-border);
            border-radius: 0.75rem;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.25);
        }

        .utm-dash-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--utm-card-border);
        }

        .utm-dash-modal-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--utm-text);
            margin: 0;
        }

        .utm-dash-modal-search {
            padding: 0.75rem 1.25rem;
            border-bottom: 1px solid var(--utm-card-border);
        }

        .utm-dash-modal-search .utm-dash-input {
            width: 100%;
        }

        .utm-dash-modal-body {
            overflow-y: auto;
            padding: 1.25rem;
        }

        .utm-dash-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.875rem;
        }

        .utm-dash-table th {
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--utm-card-border);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            color: var(--utm-text-subtle);
        }

        .utm-dash-table td {
            padding: 0.625rem 0;
            border-bottom: 1px solid var(--utm-divider);
            color: var(--utm-text-secondary);
        }

        .utm-dash-text-right {
            text-align: right;
        }
    </style>

    <div class="utm-dash">
        {{-- Top Date Filter Bar --}}
        <div class="utm-dash-card utm-dash-filter-bar">
            <div class="utm-dash-filter-controls">
                <select wire:model.live="preset" class="utm-dash-input">
                    @foreach ($presets as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>

                @if ($preset === 'custom')
                    <input
                        type="date"
                        wire:model.live="customStart"
                        class="utm-dash-input"
                    />
                    <span class="utm-dash-date-range">to</span>
                    <input
                        type="date"
                        wire:model.live="customEnd"
                        class="utm-dash-input"
                    />
                @endif
            </div>

            <div class="utm-dash-date-range">
                {{ $this->getDateRange()->start->format('M d, Y') }} — {{ $this->getDateRange()->end->format('M d, Y') }}
            </div>
        </div>

        {{-- KPI Cards --}}
        <div class="utm-dash-kpis">
            @php
                $kpis = [
                    ['label' => 'Unique Visitors', 'value' => number_format($overview['unique_visitors']), 'change' => $overview['unique_visitors_change'], 'invert' => false],
                    ['label' => 'Page Views', 'value' => number_format($overview['page_views']), 'change' => $overview['page_views_change'], 'invert' => false],
                    ['label' => 'Sessions', 'value' => number_format($overview['sessions']), 'change' => $overview['sessions_change'], 'invert' => false],
                    ['label' => 'Bounce Rate', 'value' => $overview['bounce_rate'] . '%', 'change' => $overview['bounce_rate_change'], 'invert' => true],
                    ['label' => 'Session Duration', 'value' => $this->formatDuration($overview['avg_duration_seconds']), 'change' => $overview['avg_duration_change'], 'invert' => false],
                ];
            @endphp

            @foreach ($kpis as $kpi)
                @php
                    $isPositive = $kpi['invert'] ? $kpi['change'] <= 0 : $kpi['change'] >= 0;
                @endphp
                <div class="utm-dash-card utm-dash-kpi-card">
                    <div class="utm-dash-kpi-label">{{ $kpi['label'] }}</div>
                    <div class="utm-dash-kpi-row">
                        <span class="utm-dash-kpi-value">{{ $kpi['value'] }}</span>
                        <span class="utm-dash-change {{ $isPositive ? 'utm-dash-change--pos' : 'utm-dash-change--neg' }}">
                            {{ $kpi['change'] > 0 ? '+' : '' }}{{ $kpi['change'] }}%
                        </span>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Traffic Trend Bar Visualization --}}
        <div class="utm-dash-card">
            <div class="utm-dash-card-header">
                <h3 class="utm-dash-card-title">Unique Visitors Trend</h3>
                <span class="utm-dash-date-range">
                    Peak: {{ count($timeSeries['visitors']) > 0 ? max($timeSeries['visitors']) : 0 }}
                </span>
            </div>

            @php
                $maxVal = max(1, ...(count($timeSeries['visitors']) > 0 ? $timeSeries['visitors'] : [1]));
            @endphp
            <div class="utm-dash-chart">
                @foreach ($timeSeries['visitors'] as $index => $count)
                    @php
                        $heightPct = max(4, (int) round(($count / $maxVal) * 100));
                    @endphp
                    <div class="utm-dash-bar-col" title="{{ $timeSeries['labels'][$index] ?? '' }}: {{ $count }} visitors">
                        <div class="utm-dash-bar" style="height: {{ $heightPct }}%;"></div>
                    </div>
                @endforeach
            </div>
            <div class="utm-dash-chart-axis">
                <span>{{ $timeSeries['labels'][0] ?? '' }}</span>
                <span>{{ $timeSeries['labels'][intdiv(count($timeSeries['labels']), 2)] ?? '' }}</span>
                <span>{{ $timeSeries['labels'][count($timeSeries['labels']) - 1] ?? '' }}</span>
            </div>
        </div>

        {{-- UTM Sources / Mediums / Campaigns + Events --}}
        <div class="utm-dash-grid-2">
            <div class="utm-dash-card">
                <div class="utm-dash-card-header">
                    <div class="utm-dash-tabs">
                        @foreach (['utm_source' => 'Sources', 'utm_medium' => 'Mediums', 'utm_campaign' => 'Campaigns'] as $key => $label)
                            <button
                                type="button"
                                wire:click="$set('utmTab', '{{ $key }}')"
                                class="utm-dash-tab {{ $utmTab === $key ? 'utm-dash-tab--active' : '' }}"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                    <button
                        type="button"
                        wire:click="$set('showUtmModal', true)"
                        class="utm-dash-link"
                    >
                        Expand
                    </button>
                </div>

                <div class="utm-dash-list">
                    @forelse ($utmRows as $row)
                        <div>
                            <div class="utm-dash-list-row">
                                <span class="utm-dash-list-label">{{ $row['label'] }}</span>
                                <span class="utm-dash-list-value">
                                    {{ number_format($row['visitors']) }}
                                    <span class="utm-dash-list-pct">{{ $row['percentage'] }}%</span>
                                </span>
                            </div>
                            <div class="utm-dash-track">
                                <div class="utm-dash-fill" style="width: {{ min(100, $row['percentage']) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="utm-dash-empty">No UTM data for this period.</p>
                    @endforelse
                </div>
            </div>

            {{-- Events & Conversion Goals --}}
            <div class="utm-dash-card">
                <div class="utm-dash-card-header">
                    <h3 class="utm-dash-card-title">Events &amp; Conversion Goals</h3>
                </div>
                <div class="utm-dash-list">
                    @php $maxEvent = max(1, (int) ($events->max('count') ?? 1)); @endphp
                    @forelse ($events as $event)
                        <div>
                            <div class="utm-dash-list-row">
                                <span class="utm-dash-list-label">{{ $event['label'] }}</span>
                                <span class="utm-dash-list-value">{{ number_format($event['count']) }}</span>
                            </div>
                            <div class="utm-dash-track">
                                <div class="utm-dash-fill" style="width: {{ round(($event['count'] / $maxEvent) * 100) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="utm-dash-empty">No conversion events recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Pages & Referrers --}}
        <div class="utm-dash-grid-2">
            <div class="utm-dash-card">
                <div class="utm-dash-card-header">
                    <div class="utm-dash-tabs">
                        @foreach (['pages' => 'Pages', 'entry' => 'Entry', 'exit' => 'Exit'] as $key => $label)
                            <button
                                type="button"
                                wire:click="$set('pagesTab', '{{ $key }}')"
                                class="utm-dash-tab {{ $pagesTab === $key ? 'utm-dash-tab--active' : '' }}"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="utm-dash-list">
                    @php $maxPage = max(1, (int) ($pages->max('count') ?? 1)); @endphp
                    @forelse ($pages as $page)
                        <div>
                            <div class="utm-dash-list-row">
                                <span class="utm-dash-list-label">{{ $page['label'] }}</span>
                                <span class="utm-dash-list-value">{{ number_format($page['count']) }}</span>
                            </div>
                            <div class="utm-dash-track">
                                <div class="utm-dash-fill" style="width: {{ round(($page['count'] / $maxPage) * 100) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="utm-dash-empty">No page views recorded.</p>
                    @endforelse
                </div>
            </div>

            <div class="utm-dash-card">
                <div class="utm-dash-card-header">
                    <h3 class="utm-dash-card-title">Referrers</h3>
                </div>
                <div class="utm-dash-list">
                    @php $maxRef = max(1, (int) ($referrers->max('visitors') ?? 1)); @endphp
                    @forelse ($referrers as $ref)
                        <div>
                            <div class="utm-dash-list-row">
                                <span class="utm-dash-list-label">{{ $ref['label'] }}</span>
                                <span class="utm-dash-list-value">{{ number_format($ref['visitors']) }}</span>
                            </div>
                            <div class="utm-dash-track">
                                <div class="utm-dash-fill" style="width: {{ round(($ref['visitors'] / $maxRef) * 100) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="utm-dash-empty">No referrer data.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- OS / Browsers / Devices & Countries --}}
        <div class="utm-dash-grid-2">
            <div class="utm-dash-card">
                <div class="utm-dash-card-header">
                    <div class="utm-dash-tabs">
                        @foreach (['os' => 'OS', 'browser' => 'Browsers', 'device' => 'Devices'] as $key => $label)
                            <button
                                type="button"
                                wire:click="$set('techTab', '{{ $key }}')"
                                class="utm-dash-tab {{ $techTab === $key ? 'utm-dash-tab--active' : '' }}"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="utm-dash-list">
                    @php $maxTech = max(1, (int) ($techRows->max('visitors') ?? 1)); @endphp
                    @forelse ($techRows as $row)
                        <div>
                            <div class="utm-dash-list-row">
                                <span class="utm-dash-list-label">{{ $row['label'] }}</span>
                                <span class="utm-dash-list-value">{{ number_format($row['visitors']) }}</span>
                            </div>
                            <div class="utm-dash-track">
                                <div class="utm-dash-fill" style="width: {{ round(($row['visitors'] / $maxTech) * 100) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="utm-dash-empty">No device data.</p>
                    @endforelse
                </div>
            </div>

            <div class="utm-dash-card">
                <div class="utm-dash-card-header">
                    <h3 class="utm-dash-card-title">Countries</h3>
                </div>
                <div class="utm-dash-list">
                    @php $maxCountry = max(1, (int) ($countries->max('visitors') ?? 1)); @endphp
                    @forelse ($countries as $country)
                        <div>
                            <div class="utm-dash-list-row">
                                <span class="utm-dash-list-label">{{ $country['label'] }}</span>
                                <span class="utm-dash-list-value">{{ number_format($country['visitors']) }}</span>
                            </div>
                            <div class="utm-dash-track">
                                <div class="utm-dash-fill" style="width: {{ round(($country['visitors'] / $maxCountry) * 100) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="utm-dash-empty">No country data.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Expandable UTM Modal --}}
        @if ($showUtmModal)
            <div class="utm-dash-modal-backdrop">
                <div class="utm-dash-modal">
                    <div class="utm-dash-modal-header">
                        <h3 class="utm-dash-modal-title">
                            UTM {{ ucfirst(str_replace('utm_', '', $utmTab)) }} Breakdown
                        </h3>
                        <button
                            type="button"
                            wire:click="$set('showUtmModal', false)"
                            class="utm-dash-tab"
                        >
                            Close
                        </button>
                    </div>

                    <div class="utm-dash-modal-search">
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="utmSearch"
                            placeholder="Search UTM value..."
                            class="utm-dash-input"
                        />
                    </div>

                    <div class="utm-dash-modal-body">
                        <table class="utm-dash-table">
                            <thead>
                                <tr>
                                    <th>Value</th>
                                    <th class="utm-dash-text-right">Visitors</th>
                                    <th class="utm-dash-text-right">Visitors %</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($utmModalRows as $row)
                                    <tr>
                                        <td>{{ $row['label'] }}</td>
                                        <td class="utm-dash-text-right" style="font-weight: 500; color: var(--utm-text);">{{ number_format($row['visitors']) }}</td>
                                        <td class="utm-dash-text-right">{{ $row['percentage'] }}%</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="utm-dash-empty">No matching UTM records.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
