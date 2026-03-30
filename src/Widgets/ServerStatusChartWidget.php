<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Widgets;

use Arseno25\DynamicServers\Services\DynamicServerManager;
use Arseno25\DynamicServers\Support\Permissions;
use Filament\Widgets\ChartWidget;

class ServerStatusChartWidget extends ChartWidget
{
    protected ?string $pollingInterval = '20s';

    protected int | string | array $columnSpan = 'full';

    protected ?string $heading = 'Server status distribution';

    protected ?string $description = 'Live mix of server lifecycle states currently tracked by the engine.';

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $summary = app(DynamicServerManager::class)->statusSummary();

        $statusMap = [
            'running' => ['label' => 'Running', 'color' => '#22c55e'],
            'starting' => ['label' => 'Starting', 'color' => '#3b82f6'],
            'stopping' => ['label' => 'Stopping', 'color' => '#f59e0b'],
            'stopped' => ['label' => 'Stopped', 'color' => '#64748b'],
            'errored' => ['label' => 'Errored', 'color' => '#ef4444'],
            'hanging_detected' => ['label' => 'Hanging', 'color' => '#a855f7'],
        ];

        $labels = [];
        $data = [];
        $colors = [];

        foreach ($statusMap as $key => $meta) {
            $labels[] = $meta['label'];
            $data[] = (int) ($summary[$key] ?? 0);
            $colors[] = $meta['color'];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Servers',
                    'data' => $data,
                    'backgroundColor' => $colors,
                    'borderWidth' => 0,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getMaxHeight(): ?string
    {
        return '260px';
    }

    public static function canView(): bool
    {
        return Permissions::allows(Permissions::VIEW)
            && (bool) config('dynamic-servers.features.widgets.stats_overview', true);
    }
}
