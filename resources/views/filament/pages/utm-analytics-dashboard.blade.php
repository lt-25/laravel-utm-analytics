<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Top Date Filter Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="flex flex-wrap items-center gap-3">
                <select
                    wire:model.live="preset"
                    class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-900 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                >
                    @foreach ($presets as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>

                @if ($preset === 'custom')
                    <input
                        type="date"
                        wire:model.live="customStart"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                    />
                    <span class="text-sm text-gray-500">to</span>
                    <input
                        type="date"
                        wire:model.live="customEnd"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                    />
                @endif
            </div>

            <div class="text-xs text-gray-500 dark:text-gray-400">
                {{ $this->getDateRange()->start->format('M d, Y') }} — {{ $this->getDateRange()->end->format('M d, Y') }}
            </div>
        </div>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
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
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
                    <div class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $kpi['label'] }}</div>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-2xl font-bold text-gray-900 dark:text-white">{{ $kpi['value'] }}</span>
                        <span class="text-xs font-semibold {{ $isPositive ? 'text-emerald-500' : 'text-rose-500' }}">
                            {{ $kpi['change'] > 0 ? '+' : '' }}{{ $kpi['change'] }}%
                        </span>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Traffic Trend Bar/Line Visualization --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Unique Visitors Trend</h3>
                <span class="text-xs text-gray-500 dark:text-gray-400">
                    Peak: {{ count($timeSeries['visitors']) > 0 ? max($timeSeries['visitors']) : 0 }}
                </span>
            </div>

            @php
                $maxVal = max(1, ...(count($timeSeries['visitors']) > 0 ? $timeSeries['visitors'] : [1]));
            @endphp
            <div class="flex h-44 items-end gap-1 overflow-x-auto pt-4">
                @foreach ($timeSeries['visitors'] as $index => $count)
                    @php
                        $heightPct = max(4, (int) round(($count / $maxVal) * 100));
                    @endphp
                    <div class="group relative flex flex-1 flex-col items-center justify-end" title="{{ $timeSeries['labels'][$index] ?? '' }}: {{ $count }} visitors">
                        <div
                            class="w-full min-w-[6px] rounded-t bg-emerald-500/80 transition-all group-hover:bg-emerald-400"
                            style="height: {{ $heightPct }}%;"
                        ></div>
                    </div>
                @endforeach
            </div>
            <div class="mt-2 flex justify-between text-[11px] text-gray-400">
                <span>{{ $timeSeries['labels'][0] ?? '' }}</span>
                <span>{{ $timeSeries['labels'][intdiv(count($timeSeries['labels']), 2)] ?? '' }}</span>
                <span>{{ $timeSeries['labels'][count($timeSeries['labels']) - 1] ?? '' }}</span>
            </div>
        </div>

        {{-- UTM Sources / Mediums / Campaigns + Events --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <div class="mb-4 flex items-center justify-between">
                    <div class="flex items-center gap-3 text-sm font-medium">
                        @foreach (['utm_source' => 'Sources', 'utm_medium' => 'Mediums', 'utm_campaign' => 'Campaigns'] as $key => $label)
                            <button
                                type="button"
                                wire:click="$set('utmTab', '{{ $key }}')"
                                class="{{ $utmTab === $key ? 'text-gray-900 dark:text-white font-semibold' : 'text-gray-400 hover:text-gray-600 dark:hover:text-gray-300' }}"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                    <button
                        type="button"
                        wire:click="$set('showUtmModal', true)"
                        class="text-xs font-medium text-emerald-600 hover:underline dark:text-emerald-400"
                    >
                        Expand
                    </button>
                </div>

                <div class="space-y-2.5">
                    @forelse ($utmRows as $row)
                        <div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="truncate text-gray-800 dark:text-gray-200">{{ $row['label'] }}</span>
                                <span class="font-medium text-gray-900 dark:text-white">
                                    {{ number_format($row['visitors']) }}
                                    <span class="ml-1 text-xs text-gray-400">{{ $row['percentage'] }}%</span>
                                </span>
                            </div>
                            <div class="mt-1 h-1 w-full rounded bg-gray-100 dark:bg-gray-800">
                                <div class="h-1 rounded bg-emerald-500" style="width: {{ min(100, $row['percentage']) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="py-8 text-center text-sm text-gray-400">No UTM data for this period.</p>
                    @endforelse
                </div>
            </div>

            {{-- Events & Conversion Goals --}}
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <h3 class="mb-4 text-sm font-semibold text-gray-900 dark:text-white">Events &amp; Conversion Goals</h3>
                <div class="space-y-2.5">
                    @php $maxEvent = max(1, (int) ($events->max('count') ?? 1)); @endphp
                    @forelse ($events as $event)
                        <div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="truncate text-gray-800 dark:text-gray-200">{{ $event['label'] }}</span>
                                <span class="font-medium text-gray-900 dark:text-white">{{ number_format($event['count']) }}</span>
                            </div>
                            <div class="mt-1 h-1 w-full rounded bg-gray-100 dark:bg-gray-800">
                                <div class="h-1 rounded bg-emerald-500" style="width: {{ round(($event['count'] / $maxEvent) * 100) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="py-8 text-center text-sm text-gray-400">No conversion events recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Pages & Referrers --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <div class="mb-4 flex items-center gap-3 text-sm font-medium">
                    @foreach (['pages' => 'Pages', 'entry' => 'Entry', 'exit' => 'Exit'] as $key => $label)
                        <button
                            type="button"
                            wire:click="$set('pagesTab', '{{ $key }}')"
                            class="{{ $pagesTab === $key ? 'text-gray-900 dark:text-white font-semibold' : 'text-gray-400 hover:text-gray-600 dark:hover:text-gray-300' }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
                <div class="space-y-2.5">
                    @php $maxPage = max(1, (int) ($pages->max('count') ?? 1)); @endphp
                    @forelse ($pages as $page)
                        <div>
                            <div class="flex items-center justify-between gap-4 text-sm">
                                <span class="truncate text-gray-800 dark:text-gray-200">{{ $page['label'] }}</span>
                                <span class="font-medium text-gray-900 dark:text-white">{{ number_format($page['count']) }}</span>
                            </div>
                            <div class="mt-1 h-1 w-full rounded bg-gray-100 dark:bg-gray-800">
                                <div class="h-1 rounded bg-emerald-500" style="width: {{ round(($page['count'] / $maxPage) * 100) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="py-8 text-center text-sm text-gray-400">No page views recorded.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <h3 class="mb-4 text-sm font-semibold text-gray-900 dark:text-white">Referrers</h3>
                <div class="space-y-2.5">
                    @php $maxRef = max(1, (int) ($referrers->max('visitors') ?? 1)); @endphp
                    @forelse ($referrers as $ref)
                        <div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="truncate text-gray-800 dark:text-gray-200">{{ $ref['label'] }}</span>
                                <span class="font-medium text-gray-900 dark:text-white">{{ number_format($ref['visitors']) }}</span>
                            </div>
                            <div class="mt-1 h-1 w-full rounded bg-gray-100 dark:bg-gray-800">
                                <div class="h-1 rounded bg-emerald-500" style="width: {{ round(($ref['visitors'] / $maxRef) * 100) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="py-8 text-center text-sm text-gray-400">No referrer data.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- OS / Browsers / Devices & Countries --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <div class="mb-4 flex items-center gap-3 text-sm font-medium">
                    @foreach (['os' => 'OS', 'browser' => 'Browsers', 'device' => 'Devices'] as $key => $label)
                        <button
                            type="button"
                            wire:click="$set('techTab', '{{ $key }}')"
                            class="{{ $techTab === $key ? 'text-gray-900 dark:text-white font-semibold' : 'text-gray-400 hover:text-gray-600 dark:hover:text-gray-300' }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
                <div class="space-y-2.5">
                    @php $maxTech = max(1, (int) ($techRows->max('visitors') ?? 1)); @endphp
                    @forelse ($techRows as $row)
                        <div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="truncate text-gray-800 dark:text-gray-200">{{ $row['label'] }}</span>
                                <span class="font-medium text-gray-900 dark:text-white">{{ number_format($row['visitors']) }}</span>
                            </div>
                            <div class="mt-1 h-1 w-full rounded bg-gray-100 dark:bg-gray-800">
                                <div class="h-1 rounded bg-emerald-500" style="width: {{ round(($row['visitors'] / $maxTech) * 100) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="py-8 text-center text-sm text-gray-400">No device data.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <h3 class="mb-4 text-sm font-semibold text-gray-900 dark:text-white">Countries</h3>
                <div class="space-y-2.5">
                    @php $maxCountry = max(1, (int) ($countries->max('visitors') ?? 1)); @endphp
                    @forelse ($countries as $country)
                        <div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="truncate text-gray-800 dark:text-gray-200">{{ $country['label'] }}</span>
                                <span class="font-medium text-gray-900 dark:text-white">{{ number_format($country['visitors']) }}</span>
                            </div>
                            <div class="mt-1 h-1 w-full rounded bg-gray-100 dark:bg-gray-800">
                                <div class="h-1 rounded bg-emerald-500" style="width: {{ round(($country['visitors'] / $maxCountry) * 100) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="py-8 text-center text-sm text-gray-400">No country data.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Expandable UTM Modal --}}
    @if ($showUtmModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div class="max-h-[85vh] w-full max-w-3xl overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xl dark:border-white/10 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4 dark:border-white/10">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                        UTM {{ ucfirst(str_replace('utm_', '', $utmTab)) }} Breakdown
                    </h3>
                    <button
                        type="button"
                        wire:click="$set('showUtmModal', false)"
                        class="text-sm text-gray-400 hover:text-gray-600 dark:hover:text-white"
                    >
                        Close
                    </button>
                </div>

                <div class="border-b border-gray-200 px-5 py-3 dark:border-white/10">
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="utmSearch"
                        placeholder="Search UTM value..."
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                    />
                </div>

                <div class="max-h-[60vh] overflow-y-auto p-5">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-xs uppercase text-gray-400 dark:border-white/10">
                                <th class="pb-2">Value</th>
                                <th class="pb-2 text-right">Visitors</th>
                                <th class="pb-2 text-right">Visitors %</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                            @forelse ($utmModalRows as $row)
                                <tr>
                                    <td class="py-2.5 text-gray-800 dark:text-gray-200">{{ $row['label'] }}</td>
                                    <td class="py-2.5 text-right font-medium text-gray-900 dark:text-white">{{ number_format($row['visitors']) }}</td>
                                    <td class="py-2.5 text-right text-gray-500 dark:text-gray-400">{{ $row['percentage'] }}%</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-6 text-center text-gray-400">No matching UTM records.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
