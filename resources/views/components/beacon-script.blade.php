@if (config('utm-analytics.enabled', true))
<script data-navigate-once>
(function () {
    // Livewire's wire:navigate re-runs <body> scripts on every navigation.
    // Initialise once so click and visibility listeners are not stacked.
    if (window.__utmAnalyticsBeacon) {
        return;
    }
    window.__utmAnalyticsBeacon = true;

    var endpoint = @json(route('utm-analytics.collect'));
    var fallbackToken = @json(csrf_token());
    var startedAt = Date.now();
    var screenSize = (window.screen && window.screen.width && window.screen.height)
        ? window.screen.width + 'x' + window.screen.height
        : null;

    // Read the token at send time. wire:navigate refreshes the csrf-token <meta>
    // tag, and login regenerates the token, so the value captured at render time can go stale.
    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : fallbackToken;
    }

    function send(payload) {
        payload._token = csrfToken();
        if (screenSize) {
            payload.screen = screenSize;
        }
        var blob = new Blob([JSON.stringify(payload)], { type: 'application/json' });
        if (navigator.sendBeacon) {
            navigator.sendBeacon(endpoint, blob);
        }
    }

    document.addEventListener('click', function (e) {
        var link = e.target.closest('a[href]');
        if (!link) return;
        try {
            var url = new URL(link.href, window.location.origin);
            if (url.hostname && url.hostname !== window.location.hostname) {
                send({ type: 'event', name: 'Outbound Link Click', meta: { url: url.href } });
            }
        } catch (err) {}
    });

    window.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'hidden') {
            var seconds = Math.max(1, Math.round((Date.now() - startedAt) / 1000));
            send({ type: 'duration', duration_seconds: seconds });
        }
    });
})();
</script>
@endif
