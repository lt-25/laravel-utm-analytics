<?php

namespace Lt25\UtmAnalytics\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Lt25\UtmAnalytics\Filament\UtmAnalyticsPlugin;
use Lt25\UtmAnalytics\Models\AnalyticsFunnel;
use Lt25\UtmAnalytics\Services\AnalyticsQueryService;
use Lt25\UtmAnalytics\Support\DateRange;
use UnitEnum;

class FunnelsPage extends Page
{
    protected string $view = 'utm-analytics::filament.pages.funnels';

    protected static ?string $slug = 'utm-analytics/settings/funnels';

    protected static ?string $navigationLabel = 'Funnels';

    protected static ?string $title = 'Conversion Funnels';

    protected static ?string $navigationParentItem = 'Settings';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-funnel';

    public string $preset = 'past_30_days';

    public ?int $selectedFunnelId = null;

    public string $name = '';

    /** @var list<array{type: string, value: string, label: string}> */
    public array $steps = [
        ['type' => 'path', 'value' => '/', 'label' => 'Landing'],
        ['type' => 'event', 'value' => '', 'label' => 'Conversion'],
    ];

    public function mount(): void
    {
        $first = AnalyticsFunnel::query()->orderBy('id')->first();
        $this->selectedFunnelId = $first?->id;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return UtmAnalyticsPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        $base = UtmAnalyticsPlugin::get()->getNavigationSort();

        return $base !== null ? $base + 6 : null;
    }

    public function addStep(): void
    {
        $this->steps[] = ['type' => 'path', 'value' => '', 'label' => ''];
    }

    public function removeStep(int $index): void
    {
        if (count($this->steps) <= 2) {
            return;
        }

        unset($this->steps[$index]);
        $this->steps = array_values($this->steps);
    }

    public function createFunnel(): void
    {
        $cleanName = trim($this->name);
        $cleanSteps = [];

        foreach ($this->steps as $step) {
            $value = trim((string) ($step['value'] ?? ''));

            if ($value === '') {
                continue;
            }

            $cleanSteps[] = [
                'type' => ($step['type'] ?? 'path') === 'event' ? 'event' : 'path',
                'value' => $value,
                'label' => trim((string) ($step['label'] ?? '')) ?: $value,
            ];
        }

        if ($cleanName === '' || count($cleanSteps) < 2) {
            return;
        }

        $funnel = AnalyticsFunnel::query()->create([
            'name' => mb_substr($cleanName, 0, 120),
            'steps' => $cleanSteps,
        ]);

        $this->selectedFunnelId = $funnel->id;
        $this->name = '';
        $this->steps = [
            ['type' => 'path', 'value' => '/', 'label' => 'Landing'],
            ['type' => 'event', 'value' => '', 'label' => 'Conversion'],
        ];
    }

    public function selectFunnel(int $id): void
    {
        $this->selectedFunnelId = $id;
    }

    public function deleteFunnel(int $id): void
    {
        AnalyticsFunnel::query()->whereKey($id)->delete();

        if ($this->selectedFunnelId === $id) {
            $this->selectedFunnelId = AnalyticsFunnel::query()->orderBy('id')->value('id');
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $funnels = AnalyticsFunnel::query()->orderBy('id')->get();
        $selected = $this->selectedFunnelId !== null
            ? $funnels->firstWhere('id', $this->selectedFunnelId)
            : $funnels->first();

        $report = [];

        if ($selected !== null && is_array($selected->steps)) {
            $report = app(AnalyticsQueryService::class)->getFunnel(
                $selected->steps,
                DateRange::fromPreset($this->preset),
            );
        }

        return [
            'funnels' => $funnels,
            'selectedFunnel' => $selected,
            'report' => $report,
            'presets' => DateRange::presets(),
        ];
    }
}
