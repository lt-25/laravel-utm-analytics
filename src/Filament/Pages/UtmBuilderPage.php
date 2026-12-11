<?php

namespace Lt25\UtmAnalytics\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Lt25\UtmAnalytics\Facades\UtmAnalytics;
use Lt25\UtmAnalytics\Filament\UtmAnalyticsPlugin;
use Lt25\UtmAnalytics\Models\AnalyticsLink;
use UnitEnum;

class UtmBuilderPage extends Page
{
    protected string $view = 'utm-analytics::filament.pages.utm-builder';

    protected static ?string $slug = 'utm-analytics/settings/utm-builder';

    protected static ?string $navigationLabel = 'UTM Builder';

    protected static ?string $title = 'UTM Link Builder';

    protected static ?string $navigationParentItem = 'Settings';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-link';

    public string $name = '';

    public string $baseUrl = '';

    public string $utmSource = '';

    public string $utmMedium = '';

    public string $utmCampaign = '';

    public string $utmTerm = '';

    public string $utmContent = '';

    /** @var list<array{key: string, value: string}> */
    public array $customParams = [];

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return UtmAnalyticsPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        $base = UtmAnalyticsPlugin::get()->getNavigationSort();

        return $base !== null ? $base + 7 : null;
    }

    public function addCustomParam(): void
    {
        $this->customParams[] = ['key' => '', 'value' => ''];
    }

    public function removeCustomParam(int $index): void
    {
        unset($this->customParams[$index]);
        $this->customParams = array_values($this->customParams);
    }

    public function generatedUrl(): string
    {
        $custom = [];

        foreach ($this->customParams as $pair) {
            $k = trim((string) ($pair['key'] ?? ''));
            $v = trim((string) ($pair['value'] ?? ''));

            if ($k !== '' && $v !== '') {
                $custom[$k] = $v;
            }
        }

        return UtmAnalytics::buildUrl($this->baseUrl, [
            'utm_source' => $this->utmSource,
            'utm_medium' => $this->utmMedium,
            'utm_campaign' => $this->utmCampaign,
            'utm_term' => $this->utmTerm,
            'utm_content' => $this->utmContent,
        ], $custom);
    }

    public function saveLink(): void
    {
        $url = $this->generatedUrl();

        if ($url === '') {
            return;
        }

        $custom = [];

        foreach ($this->customParams as $pair) {
            $k = trim((string) ($pair['key'] ?? ''));
            $v = trim((string) ($pair['value'] ?? ''));

            if ($k !== '' && $v !== '') {
                $custom[$k] = $v;
            }
        }

        $label = trim($this->name) !== ''
            ? trim($this->name)
            : (trim($this->utmCampaign) !== '' ? trim($this->utmCampaign) : $url);

        AnalyticsLink::query()->create([
            'name' => mb_substr($label, 0, 120),
            'base_url' => mb_substr(trim($this->baseUrl), 0, 2048),
            'utm_source' => trim($this->utmSource) ?: null,
            'utm_medium' => trim($this->utmMedium) ?: null,
            'utm_campaign' => trim($this->utmCampaign) ?: null,
            'utm_term' => trim($this->utmTerm) ?: null,
            'utm_content' => trim($this->utmContent) ?: null,
            'custom_params' => $custom !== [] ? $custom : null,
            'generated_url' => $url,
        ]);

        $this->name = '';
    }

    public function deleteLink(int $id): void
    {
        AnalyticsLink::query()->whereKey($id)->delete();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'previewUrl' => $this->generatedUrl(),
            'savedLinks' => AnalyticsLink::query()->latest('id')->limit(50)->get(),
        ];
    }
}
