<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Widgets;

use Arseno25\DynamicServers\Services\DynamicServerManager;
use Arseno25\DynamicServers\Support\Permissions;
use Filament\Widgets\ChartWidget;

class QueuePressureWidget extends ChartWidget
{
    protected ?string $pollingInterval = '20s';

    protected int | string | array $columnSpan = 'full';

    protected ?string $heading = 'Queue pressure snapshot';

    protected ?string $description = 'Current queue pressure, suggested desired capacity, and provisioned servers.';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $manager = app(DynamicServerManager::class);
        $policy = $manager->activePolicy();
        $pressure = $manager->queuePressure($policy);
        $provisionedCount = $manager->provisionedCount();

        return [
            'datasets' => [
                [
                    'label' => "{$pressure['label']} ({$pressure['queue_name']})",
                    'data' => [
                        (float) $pressure['value'],
                        (int) $pressure['suggested_desired_count'],
                        $provisionedCount,
                    ],
                    'backgroundColor' => ['#6366f1', '#22c55e', '#0ea5e9'],
                    'borderColor' => ['#4f46e5', '#16a34a', '#0284c7'],
                    'borderWidth' => 1,
                ],
            ],
            'labels' => ['Queue pressure', 'Suggested desired', 'Provisioned'],
        ];
    }

    protected function getMaxHeight(): ?string
    {
        return '260px';
    }

    public static function canView(): bool
    {
        return Permissions::allows(Permissions::VIEW) &&
            (bool) config(
                'dynamic-servers.features.widgets.queue_pressure',
                true,
            );
    }
}
