<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers;

use Arseno25\DynamicServers\Pages\DynamicServersSettings;
use Arseno25\DynamicServers\Pages\ScalingControl;
use Arseno25\DynamicServers\Resources\Servers\ServerResource;
use Arseno25\DynamicServers\Widgets\HangingServersWidget;
use Arseno25\DynamicServers\Widgets\QueuePressureWidget;
use Arseno25\DynamicServers\Widgets\ServerStatsOverview;
use Arseno25\DynamicServers\Widgets\ServerStatusChartWidget;
use Filament\Contracts\Plugin;
use Filament\Panel;

class DynamicServersPlugin implements Plugin
{
    public function getId(): string
    {
        return 'dynamic-servers';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->resources([ServerResource::class])
            ->pages([ScalingControl::class, DynamicServersSettings::class])
            ->widgets([
                ServerStatsOverview::class,
                QueuePressureWidget::class,
                ServerStatusChartWidget::class,
                HangingServersWidget::class,
            ]);
    }

    public function boot(Panel $panel): void {}

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament()->getPlugin('dynamic-servers');

        return $plugin;
    }
}
