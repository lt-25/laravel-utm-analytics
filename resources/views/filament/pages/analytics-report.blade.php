<x-filament-panels::page>
    <div class="utm-dash">
        <x-filament::section>
            <div class="utm-dash-toolbar">
                <div class="utm-dash-tabs">
                    @foreach ($tabs as $key => $label)
                        <button
                            type="button"
                            wire:click="setTab('{{ $key }}')"
                            class="utm-dash-tab {{ $activeTab === $key ? 'utm-dash-tab--active' : '' }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                <div class="utm-dash-filters">
                    <select wire:model.live="preset" class="utm-dash-select" aria-label="Date range">
                        @foreach ($presets as $presetKey => $presetLabel)
                            <option value="{{ $presetKey }}">{{ $presetLabel }}</option>
                        @endforeach
                    </select>

                    @if ($preset === 'custom')
                        <input type="date" wire:model.live="customStart" class="utm-dash-select" aria-label="Start date" />
                        <input type="date" wire:model.live="customEnd" class="utm-dash-select" aria-label="End date" />
                    @endif

                    <input
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Search..."
                        class="utm-dash-input utm-dash-search"
                        aria-label="Search"
                    />
                </div>
            </div>

            @if ($rows === [])
                <p class="utm-dash-empty">No records found for this date range.</p>
            @elseif ($mode === 'events')
                <div class="utm-dash-table-wrap">
                    <table class="utm-dash-table">
                        <thead>
                            <tr>
                                <th>Event</th>
                                <th>Metadata</th>
                                <th class="utm-dash-text-right">{{ $valueHeader }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td style="font-weight: 500; color: var(--utm-text);">{{ $row['name'] }}</td>
                                    <td>
                                        @if ($row['meta'] !== null)
                                            <code class="utm-dash-code">{{ json_encode($row['meta'], JSON_UNESCAPED_SLASHES) }}</code>
                                        @else
                                            <span class="utm-dash-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="utm-dash-text-right" style="white-space: nowrap;">{{ $row['occurred_at'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="utm-dash-table-wrap">
                    <table class="utm-dash-table">
                        <thead>
                            <tr>
                                <th>Value</th>
                                <th class="utm-dash-text-right">{{ $valueHeader }}</th>
                                <th class="utm-dash-text-right" style="width: 7rem;">Share</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td>
                                        <div style="font-weight: 500; color: var(--utm-text);">{{ $row['label'] }}</div>
                                        <div class="utm-dash-track" style="max-width: 24rem;">
                                            <div class="utm-dash-fill" style="width: {{ $row['bar'] }}%"></div>
                                        </div>
                                    </td>
                                    <td class="utm-dash-text-right" style="font-weight: 600; color: var(--utm-text);">
                                        {{ number_format($row['value']) }}
                                    </td>
                                    <td class="utm-dash-text-right">
                                        {{ number_format($row['percent'], 1) }}%
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($total > 0)
                <div class="utm-dash-pager">
                    <span class="utm-dash-muted">
                        Showing {{ number_format($from) }}–{{ number_format($to) }} of {{ number_format($total) }}
                    </span>

                    @if ($lastPage > 1)
                        <div class="utm-dash-pager-btns">
                            <button
                                type="button"
                                wire:click="previousPage"
                                @disabled($currentPage <= 1)
                                class="utm-dash-btn"
                            >
                                Previous
                            </button>
                            <span class="utm-dash-muted">Page {{ $currentPage }} / {{ $lastPage }}</span>
                            <button
                                type="button"
                                wire:click="nextPage"
                                @disabled($currentPage >= $lastPage)
                                class="utm-dash-btn"
                            >
                                Next
                            </button>
                        </div>
                    @endif
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
