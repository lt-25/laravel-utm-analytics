<x-filament::section heading="Events & conversion goals">

    <div class="utm-dash">
        @include('utm-analytics::filament.partials.ranked-list', ['rows' => $rows, 'empty' => 'No conversion events recorded yet.'])
    </div>
</x-filament::section>
