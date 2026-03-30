<?php

declare(strict_types=1);

use Arseno25\DynamicServers\Pages\DynamicServersSettings;
use Arseno25\DynamicServers\Pages\ScalingControl;
use Arseno25\DynamicServers\Resources\Servers\ServerResource;
use Arseno25\DynamicServers\Widgets\HangingServersWidget;
use Arseno25\DynamicServers\Widgets\QueuePressureWidget;
use Arseno25\DynamicServers\Widgets\ServerStatsOverview;
use Arseno25\DynamicServers\Widgets\ServerStatusChartWidget;
use Filament\Facades\Filament;
use Illuminate\Contracts\Console\Kernel;

it(
    'registers resources pages and widgets on the current panel',
    function (): void {
        $panel = Filament::getCurrentOrDefaultPanel();

        expect($panel->getResources())
            ->toContain(ServerResource::class)
            ->and($panel->getPages())
            ->toContain(ScalingControl::class, DynamicServersSettings::class)
            ->and($panel->getWidgets())
            ->toContain(
                ServerStatsOverview::class,
                QueuePressureWidget::class,
                ServerStatusChartWidget::class,
                HangingServersWidget::class,
            );
    },
);

it('registers the install command', function (): void {
    expect(
        array_key_exists(
            'dynamic-servers-plugin:install',
            app(Kernel::class)->all(),
        ),
    )->toBeTrue();
});
