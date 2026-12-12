<x-filament-panels::page>
    <div class="utm-dash">
        <x-filament::section heading="Build UTM Link">
            <form wire:submit="saveLink" style="display: flex; flex-direction: column; gap: 0.75rem;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)); gap: 0.75rem;">
                    <div>
                        <label class="utm-dash-muted" style="display: block; margin-bottom: 0.25rem;">Label (optional)</label>
                        <input type="text" wire:model="name" placeholder="e.g. Spring Newsletter" class="utm-dash-input" />
                    </div>
                    <div>
                        <label class="utm-dash-muted" style="display: block; margin-bottom: 0.25rem;">Destination URL *</label>
                        <input type="url" wire:model.live="baseUrl" placeholder="https://example.com/landing" class="utm-dash-input" required />
                    </div>
                    <div>
                        <label class="utm-dash-muted" style="display: block; margin-bottom: 0.25rem;">utm_source</label>
                        <input type="text" wire:model.live="utmSource" placeholder="e.g. instagram, google" class="utm-dash-input" />
                    </div>
                    <div>
                        <label class="utm-dash-muted" style="display: block; margin-bottom: 0.25rem;">utm_medium</label>
                        <input type="text" wire:model.live="utmMedium" placeholder="e.g. cpc, social, email" class="utm-dash-input" />
                    </div>
                    <div>
                        <label class="utm-dash-muted" style="display: block; margin-bottom: 0.25rem;">utm_campaign</label>
                        <input type="text" wire:model.live="utmCampaign" placeholder="e.g. launch_2026" class="utm-dash-input" />
                    </div>
                    <div>
                        <label class="utm-dash-muted" style="display: block; margin-bottom: 0.25rem;">utm_term</label>
                        <input type="text" wire:model.live="utmTerm" placeholder="optional" class="utm-dash-input" />
                    </div>
                    <div>
                        <label class="utm-dash-muted" style="display: block; margin-bottom: 0.25rem;">utm_content</label>
                        <input type="text" wire:model.live="utmContent" placeholder="optional" class="utm-dash-input" />
                    </div>
                </div>

                @if ($customParams !== [])
                    <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                        <span class="utm-dash-muted">Custom Query Parameters</span>
                        @foreach ($customParams as $index => $pair)
                            <div style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 0.5rem;">
                                <input type="text" wire:model.live="customParams.{{ $index }}.key" placeholder="Param key (e.g. test_param)" class="utm-dash-input" />
                                <input type="text" wire:model.live="customParams.{{ $index }}.value" placeholder="Param value (e.g. google)" class="utm-dash-input" />
                                <button type="button" wire:click="removeCustomParam({{ $index }})" class="utm-dash-btn">Remove</button>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="utm-dash-head">
                    <button type="button" wire:click="addCustomParam" class="utm-dash-btn">+ Add Custom Param</button>
                    <button type="submit" class="utm-dash-btn" style="background-color: var(--utm-accent); color: #ffffff; border-color: var(--utm-accent);">
                        Save Link
                    </button>
                </div>

                @if ($previewUrl !== '')
                    <div style="padding: 0.75rem; border: 1px solid var(--utm-border); border-radius: 0.5rem; display: flex; align-items: center; justify-content: space-between; gap: 0.75rem;">
                        <code class="utm-dash-code" style="font-size: 0.8125rem; color: var(--utm-text);">{{ $previewUrl }}</code>
                        <button
                            type="button"
                            x-data="{
                                copied: false,
                                async copy() {
                                    const text = @js($previewUrl);
                                    try {
                                        if (navigator.clipboard && window.isSecureContext) {
                                            await navigator.clipboard.writeText(text);
                                        } else {
                                            const el = document.createElement('textarea');
                                            el.value = text;
                                            el.setAttribute('readonly', '');
                                            el.style.position = 'fixed';
                                            el.style.left = '-9999px';
                                            document.body.appendChild(el);
                                            el.select();
                                            document.execCommand('copy');
                                            document.body.removeChild(el);
                                        }
                                        this.copied = true;
                                        setTimeout(() => this.copied = false, 1500);
                                    } catch (e) {}
                                }
                            }"
                            x-on:click="copy()"
                            class="utm-dash-btn"
                            x-text="copied ? 'Copied!' : 'Copy'"
                        >
                            Copy
                        </button>
                    </div>
                @endif
            </form>
        </x-filament::section>

        <x-filament::section heading="Saved Links">
            @if ($savedLinks->isEmpty())
                <p class="utm-dash-empty">No saved UTM links yet.</p>
            @else
                <div class="utm-dash-table-wrap">
                    <table class="utm-dash-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Generated URL</th>
                                <th class="utm-dash-text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($savedLinks as $link)
                                <tr>
                                    <td style="font-weight: 500; color: var(--utm-text); white-space: nowrap;">{{ $link->name }}</td>
                                    <td><code class="utm-dash-code">{{ $link->generated_url }}</code></td>
                                    <td class="utm-dash-text-right" style="white-space: nowrap;">
                                        <button
                                            type="button"
                                            x-data="{
                                                copied: false,
                                                async copy() {
                                                    const text = @js($link->generated_url);
                                                    try {
                                                        if (navigator.clipboard && window.isSecureContext) {
                                                            await navigator.clipboard.writeText(text);
                                                        } else {
                                                            const el = document.createElement('textarea');
                                                            el.value = text;
                                                            el.setAttribute('readonly', '');
                                                            el.style.position = 'fixed';
                                                            el.style.left = '-9999px';
                                                            document.body.appendChild(el);
                                                            el.select();
                                                            document.execCommand('copy');
                                                            document.body.removeChild(el);
                                                        }
                                                        this.copied = true;
                                                        setTimeout(() => this.copied = false, 1500);
                                                    } catch (e) {}
                                                }
                                            }"
                                            x-on:click="copy()"
                                            class="utm-dash-btn"
                                            x-text="copied ? 'Copied!' : 'Copy'"
                                        >
                                            Copy
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="deleteLink({{ $link->id }})"
                                            class="utm-dash-btn"
                                            style="color: var(--utm-danger); margin-left: 0.25rem;"
                                        >
                                            Delete
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
