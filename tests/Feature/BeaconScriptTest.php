<?php

it('renders the beacon as a guarded script that survives wire:navigate', function (): void {
    $html = view('utm-analytics::components.beacon-script')->render();

    expect($html)
        ->toContain('<script data-navigate-once>')
        ->toContain('window.__utmAnalyticsBeacon')
        ->toContain('meta[name="csrf-token"]')
        ->toContain('var endpoint = '.json_encode(route('utm-analytics.collect')).';')
        ->not->toContain('@json');
});

it('renders nothing when analytics is disabled', function (): void {
    config(['utm-analytics.enabled' => false]);

    $html = view('utm-analytics::components.beacon-script')->render();

    expect(trim($html))->toBe('');
});
