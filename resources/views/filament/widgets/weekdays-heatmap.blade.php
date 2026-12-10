<x-filament::section heading="Weekdays × hour">

    <div class="utm-dash">
        <p class="utm-dash-muted" style="margin: 0;">Unique visitors by weekday and hour (site time).</p>

        <div class="utm-heat-wrap">
            <div class="utm-heat">
                <div></div>
                @for ($hour = 0; $hour < 24; $hour++)
                    <div class="utm-heat-hour">{{ $hour % 3 === 0 ? sprintf('%02d', $hour) : '' }}</div>
                @endfor

                @foreach ($days as $dayNumber => $dayName)
                    <div class="utm-heat-day">{{ $dayName }}</div>
                    @for ($hour = 0; $hour < 24; $hour++)
                        @php
                            $value = (int) ($grid[$dayNumber][$hour] ?? 0);
                            $alpha = $max > 0 ? 0.08 + 0.92 * ($value / $max) : 0.08;
                        @endphp
                        <div
                            class="utm-heat-cell"
                            title="{{ $dayName }} {{ sprintf('%02d:00', $hour) }}: {{ number_format($value) }} visitors"
                            style="background-color: rgba(16, 185, 129, {{ round($alpha, 3) }});"
                        ></div>
                    @endfor
                @endforeach
            </div>
        </div>
    </div>
</x-filament::section>
