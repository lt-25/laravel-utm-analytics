<x-filament::section heading="Acquisition">

    <div class="utm-dash">
        <div class="utm-dash-head">
            @include('utm-analytics::filament.partials.tabs', ['options' => $tabs, 'active' => $activeTab, 'model' => 'referrersTab'])
        </div>

        @include('utm-analytics::filament.partials.ranked-list', ['rows' => $rows, 'empty' => 'No referrer data for this period.'])
    </div>
</x-filament::section>
