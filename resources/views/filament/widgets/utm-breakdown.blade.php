<x-filament::section heading="UTM attribution">

    <div class="utm-dash">
        <div class="utm-dash-head">
            @include('utm-analytics::filament.partials.tabs', ['options' => $tabs, 'active' => $activeTab, 'model' => 'utmTab'])

            <button type="button" wire:click="$set('showModal', true)" class="utm-dash-link">Expand</button>
        </div>

        @include('utm-analytics::filament.partials.ranked-list', ['rows' => $rows, 'empty' => 'No UTM data for this period.'])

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
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($modalRows as $row)
                                    <tr>
                                        <td>{{ $row['label'] }}</td>
                                        <td class="utm-dash-text-right" style="font-weight: 600; color: var(--utm-text);">{{ number_format($row['value']) }}</td>
                                        <td class="utm-dash-text-right">{{ $row['percent'] }}%</td>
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
</x-filament::section>
