<x-filament::section heading="UTM attribution">

    <div class="utm-dash">
        <div class="utm-dash-head">
            @include('utm-analytics::filament.partials.tabs', ['options' => $tabs, 'active' => $activeTab, 'model' => 'utmTab'])

            <div class="utm-dash-head-actions">
                @if ($hasAnyUtmFilter)
                    <button type="button" wire:click="clearUtmFilters" class="utm-dash-chip" title="Clear UTM filters">
                        @if ($activeFilterLabel)
                            {{ str_replace('utm_', '', $activeTab) }}: {{ $activeFilterLabel }}
                        @else
                            UTM filtered
                        @endif
                        <span aria-hidden="true">×</span>
                    </button>
                @endif
                <button type="button" wire:click="$set('showModal', true)" class="utm-dash-link">Expand</button>
            </div>
        </div>

        @include('utm-analytics::filament.partials.ranked-list', [
            'rows' => $rows,
            'empty' => 'No UTM data for this period.',
            'filterable' => $filterable,
            'activeFilterLabel' => $activeFilterLabel,
        ])

        @if ($showModal)
            <div class="utm-dash-modal-backdrop">
                <div class="utm-dash-modal" role="dialog" aria-modal="true">
                    <div class="utm-dash-modal-header">
                        <h3 class="utm-dash-modal-title">{{ $modalTitle }}</h3>
                        <button type="button" wire:click="$set('showModal', false)" class="utm-dash-tab">Close</button>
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
                                    <th class="utm-dash-text-right" style="width: 2.5rem;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($modalRows as $row)
                                    <tr @class(['utm-dash-table-row--active' => $activeFilterLabel === $row['label']])>
                                        <td>{{ $row['label'] }}</td>
                                        <td class="utm-dash-text-right" style="font-weight: 600; color: var(--utm-text);">{{ number_format($row['value']) }}</td>
                                        <td class="utm-dash-text-right">{{ $row['percent'] }}%</td>
                                        <td class="utm-dash-text-right">
                                            <button
                                                type="button"
                                                class="utm-dash-filter-btn utm-dash-filter-btn--visible"
                                                wire:click="applyUtmFilter({{ \Illuminate\Support\Js::from($row['label']) }})"
                                                title="Filter dashboard by {{ $row['label'] }}"
                                                aria-label="Filter dashboard by {{ $row['label'] }}"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path d="M12.232 4.232a2.5 2.5 0 0 1 3.536 3.536l-1.225 1.224a.75.75 0 0 0 1.061 1.06l1.224-1.224a4 4 0 0 0-5.656-5.656l-3 3a4 4 0 0 0 .225 5.865.75.75 0 0 0 .977-1.138 2.5 2.5 0 0 1-.142-3.667l3-3Z" />
                                                    <path d="M11.603 7.963a.75.75 0 0 0-.977 1.138 2.5 2.5 0 0 1 .142 3.667l-3 3a2.5 2.5 0 0 1-3.536-3.536l1.225-1.224a.75.75 0 0 0-1.061-1.06l-1.224 1.224a4 4 0 1 0 5.656 5.656l3-3a4 4 0 0 0-.225-5.865Z" />
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="utm-dash-empty">No matching UTM records.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament::section>
