<x-filament-panels::page>
    <div class="utm-dash">
        <x-filament::section heading="Funnel Report">
            <div class="utm-dash-toolbar">
                <div class="utm-dash-tabs">
                    @forelse ($funnels as $funnel)
                        <button
                            type="button"
                            wire:click="selectFunnel({{ $funnel->id }})"
                            class="utm-dash-tab {{ $selectedFunnel?->id === $funnel->id ? 'utm-dash-tab--active' : '' }}"
                        >
                            {{ $funnel->name }}
                        </button>
                    @empty
                        <span class="utm-dash-muted">No funnels created yet. Use the form below to create one.</span>
                    @endforelse
                </div>

                <div class="utm-dash-filters">
                    <select wire:model.live="preset" class="utm-dash-select" aria-label="Date range">
                        @foreach ($presets as $presetKey => $presetLabel)
                            <option value="{{ $presetKey }}">{{ $presetLabel }}</option>
                        @endforeach
                    </select>

                    @if ($selectedFunnel)
                        <button
                            type="button"
                            wire:click="deleteFunnel({{ $selectedFunnel->id }})"
                            class="utm-dash-btn"
                            style="color: var(--utm-danger);"
                        >
                            Delete
                        </button>
                    @endif
                </div>
            </div>

            @if ($selectedFunnel && $report !== [])
                <p class="utm-dash-muted" style="margin: 0 0 0.75rem;">
                    Event steps count unique visitors who fired that exact event name
                    (see <strong>Events &amp; Goals</strong> for names like <code>user_registered</code> / <code>jobs_applied</code>).
                    Later steps only count visitors who also completed every previous step.
                </p>
                <div class="utm-dash-list">
                    @foreach ($report as $index => $step)
                        <div>
                            <div class="utm-dash-list-row">
                                <span class="utm-dash-list-label">
                                    <strong>Step {{ $index + 1 }}:</strong> {{ $step['label'] }}
                                    <span class="utm-dash-muted">({{ $step['type'] }}: {{ $step['value'] }})</span>
                                </span>
                                <span class="utm-dash-list-value">
                                    {{ number_format($step['visitors']) }}
                                    <span class="utm-dash-list-pct">{{ number_format($step['conversion_rate'], 1) }}%</span>
                                    @if ($index > 0)
                                        <span class="utm-dash-list-pct" style="color: var(--utm-danger);">
                                            -{{ number_format($step['drop_off'], 1) }}% drop
                                        </span>
                                    @endif
                                </span>
                            </div>
                            <div class="utm-dash-track" style="height: 0.5rem;">
                                <div class="utm-dash-fill" style="width: {{ min(100, $step['conversion_rate']) }}%"></div>
                            </div>
                            @if ($step['visitors'] === 0 && $step['type'] === 'event')
                                <p class="utm-dash-muted" style="margin: 0.25rem 0 0;">
                                    No visitors matched event <code>{{ $step['value'] }}</code> in this range.
                                    Confirm the name matches Events &amp; Goals exactly.
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @elseif ($selectedFunnel)
                <p class="utm-dash-empty">No matching visitors for this funnel in the selected date range.</p>
            @endif
        </x-filament::section>

        <x-filament::section heading="Create Funnel">
            <form wire:submit="createFunnel" style="display: flex; flex-direction: column; gap: 0.75rem;">
                <div>
                    <label class="utm-dash-muted" style="display: block; margin-bottom: 0.25rem;">Funnel Name</label>
                    <input
                        type="text"
                        wire:model="name"
                        placeholder="e.g. Signup Funnel"
                        class="utm-dash-input"
                        required
                    />
                </div>

                @foreach ($steps as $index => $step)
                    <div style="display: grid; grid-template-columns: 8rem 1fr 1fr auto; gap: 0.5rem; align-items: center;">
                        <select wire:model="steps.{{ $index }}.type" class="utm-dash-select">
                            <option value="path">Page Path</option>
                            <option value="event">Event Name</option>
                        </select>
                        <input
                            type="text"
                            wire:model="steps.{{ $index }}.value"
                            placeholder="{{ ($step['type'] ?? 'path') === 'event' ? 'e.g. user_registered' : 'e.g. /pricing' }}"
                            class="utm-dash-input"
                        />
                        <input
                            type="text"
                            wire:model="steps.{{ $index }}.label"
                            placeholder="Step label (optional)"
                            class="utm-dash-input"
                        />
                        @if (count($steps) > 2)
                            <button type="button" wire:click="removeStep({{ $index }})" class="utm-dash-btn">Remove</button>
                        @endif
                    </div>
                @endforeach

                <div class="utm-dash-head">
                    <button type="button" wire:click="addStep" class="utm-dash-btn">+ Add Step</button>
                    <button type="submit" class="utm-dash-btn" style="background-color: var(--utm-accent); color: #ffffff; border-color: var(--utm-accent);">
                        Save Funnel
                    </button>
                </div>
            </form>
        </x-filament::section>
    </div>
</x-filament-panels::page>
