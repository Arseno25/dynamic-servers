<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Widgets;

use Arseno25\DynamicServers\Services\DynamicServerManager;
use Arseno25\DynamicServers\Support\Permissions;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ServerStatsOverview extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '20s';

    protected function getStats(): array
    {
        $summary = app(DynamicServerManager::class)->statusSummary();

        return [
            Stat::make('Total', (string) ($summary['total'] ?? 0)),
            Stat::make('Running', (string) ($summary['running'] ?? 0)),
            Stat::make('Starting', (string) ($summary['starting'] ?? 0)),
            Stat::make('Stopping', (string) ($summary['stopping'] ?? 0)),
            Stat::make('Stopped', (string) ($summary['stopped'] ?? 0)),
            Stat::make('Errored', (string) ($summary['errored'] ?? 0)),
            Stat::make('Hanging', (string) ($summary['hanging_detected'] ?? 0)),
        ];
    }

    public static function canView(): bool
    {
        return Permissions::allows(Permissions::VIEW)
            && (bool) config('dynamic-servers.features.widgets.stats_overview', true);
    }
}
