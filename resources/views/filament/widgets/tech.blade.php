<x-filament::section heading="Technology">

    <div class="utm-dash">
        <div class="utm-dash-head">
            @include('utm-analytics::filament.partials.tabs', ['options' => $tabs, 'active' => $activeTab, 'model' => 'techTab'])
        </div>

        @include('utm-analytics::filament.partials.ranked-list', ['rows' => $rows, 'empty' => 'No data for this period.'])
    </div>
</x-filament::section>
