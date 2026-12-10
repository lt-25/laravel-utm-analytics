<?php

use Lt25\UtmAnalytics\Services\AnalyticsExporter;
use Lt25\UtmAnalytics\Support\DateRange;

it('lists every exportable dataset', function (): void {
    expect(array_keys(AnalyticsExporter::datasets()))
        ->toContain('overview', 'utm_source', 'channels', 'hostname', 'screen_resolution', 'language', 'heatmap');
});

it('streams a UTF-8 CSV with headers and rows', function (): void {
    makeAnalyticsSession('one', ['utm_source' => 'aiefl_0712_wp', 'utm_medium' => 'whatsapp']);

    $exporter = app(AnalyticsExporter::class);
    $response = $exporter->stream(DateRange::fromPreset('today'), 'utm_source');

    expect($response->headers->get('Content-Type'))->toContain('text/csv')
        ->and($response->headers->get('Content-Disposition'))->toContain('utm-analytics-utm_source-');

    ob_start();
    $response->sendContent();
    $csv = ob_get_clean();

    expect($csv)->toStartWith("\xEF\xBB\xBF")
        ->toContain('Value,Visitors,"Visitors %"')
        ->toContain('aiefl_0712_wp');
});

it('neutralises spreadsheet formula injection in text cells', function (): void {
    makeAnalyticsSession('evil', ['utm_source' => '=HYPERLINK("http://evil.test")']);

    $exporter = app(AnalyticsExporter::class);
    $data = $exporter->build(DateRange::fromPreset('today'), 'utm_source');

    expect($data['rows'][0][0])->toBe('=HYPERLINK("http://evil.test")');

    expect($exporter->sanitizeCell('=1+1'))->toBe("'=1+1")
        ->and($exporter->sanitizeCell('+cmd'))->toBe("'+cmd")
        ->and($exporter->sanitizeCell('-5'))->toBe("'-5")
        ->and($exporter->sanitizeCell('@SUM(A1)'))->toBe("'@SUM(A1)")
        ->and($exporter->sanitizeCell(-5))->toBe(-5)
        ->and($exporter->sanitizeCell('Direct / None'))->toBe('Direct / None');
});

it('exports the weekday heatmap as one row per weekday and hour', function (): void {
    makeAnalyticsSession('h');

    $data = app(AnalyticsExporter::class)->build(DateRange::fromPreset('today'), 'heatmap');

    expect($data['headers'])->toBe(['Day', 'Hour', 'Unique Visitors'])
        ->and($data['rows'])->toHaveCount(7 * 24);
});

it('reports unknown datasets without throwing', function (): void {
    $data = app(AnalyticsExporter::class)->build(DateRange::fromPreset('today'), 'nope');

    expect($data['headers'])->toBe(['Error']);
});
