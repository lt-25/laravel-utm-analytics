<x-filament-panels::page>
    <div class="utm-dash">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr)); gap: 1rem;">
            <x-filament::section heading="Conversion Funnels">
                <p class="utm-dash-muted" style="margin: 0 0 0.75rem;">
                    Define multi-step journeys (pages &amp; events) and inspect visitor drop-off.
                </p>
                <div class="utm-dash-head">
                    <span style="font-weight: 600;">{{ number_format($funnelsCount) }} saved</span>
                    <a href="{{ $funnelsUrl }}" class="utm-dash-link">Open Funnels →</a>
                </div>
            </x-filament::section>

            <x-filament::section heading="UTM Link Builder">
                <p class="utm-dash-muted" style="margin: 0 0 0.75rem;">
                    Generate campaign URLs with standard UTM tags and custom query parameters.
                </p>
                <div class="utm-dash-head">
                    <span style="font-weight: 600;">{{ number_format($linksCount) }} saved</span>
                    <a href="{{ $utmBuilderUrl }}" class="utm-dash-link">Open UTM Builder →</a>
                </div>
            </x-filament::section>
        </div>

        <x-filament::section heading="Current Configuration">
            <table class="utm-dash-table">
                <tbody>
                    @foreach ($configSummary as $label => $value)
                        <tr>
                            <td style="font-weight: 500; color: var(--utm-text);">{{ $label }}</td>
                            <td class="utm-dash-text-right">{{ $value }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-filament::section>
    </div>
</x-filament-panels::page>
