{{--
    Sub-menu tabs. Expects: $options (key => label), $active, $model (Livewire property name).
--}}
<div class="utm-dash-tabs" role="tablist">
    @foreach ($options as $key => $label)
        <button
            type="button"
            role="tab"
            aria-selected="{{ $active === $key ? 'true' : 'false' }}"
            wire:click="$set('{{ $model }}', '{{ $key }}')"
            class="utm-dash-tab {{ $active === $key ? 'utm-dash-tab--active' : '' }}"
        >
            {{ $label }}
        </button>
    @endforeach
</div>
