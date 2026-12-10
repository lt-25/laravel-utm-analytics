<x-filament::section heading="Pages">

    <div class="utm-dash">
        <div class="utm-dash-head">
            @include('utm-analytics::filament.partials.tabs', ['options' => $tabs, 'active' => $activeTab, 'model' => 'pagesTab'])
        </div>

        @include('utm-analytics::filament.partials.ranked-list', ['rows' => $rows, 'empty' => 'No page data for this period.'])
    </div>
</x-filament::section>
