<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Pages;

use Arseno25\DynamicServers\Models\DynamicServerActionLog;
use Arseno25\DynamicServers\Services\DynamicServerManager;
use Arseno25\DynamicServers\Support\Navigation;
use Arseno25\DynamicServers\Support\Permissions;
use Arseno25\DynamicServers\Widgets\HangingServersWidget;
use Arseno25\DynamicServers\Widgets\QueuePressureWidget;
use Arseno25\DynamicServers\Widgets\ServerStatsOverview;
use Arseno25\DynamicServers\Widgets\ServerStatusChartWidget;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Throwable;

class ScalingControl extends Page
{
    protected string $view = 'dynamic-servers::pages.scaling-control';

    protected static ?string $navigationLabel = 'Scaling control';

    public static function getNavigationGroup(): ?string
    {
        return Navigation::group();
    }

    public static function getNavigationIcon(): string
    {
        return 'heroicon-o-adjustments-horizontal';
    }

    public static function getNavigationSort(): ?int
    {
        return Navigation::sort('scaling', 41);
    }

    public static function canAccess(): bool
    {
        return Permissions::allows(Permissions::CONTROL);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('increase')
                ->label('Increase desired')
                ->icon('heroicon-m-plus')
                ->visible(
                    fn (): bool => (bool) config(
                        'dynamic-servers.features.manual_scaling',
                        true,
                    ),
                )
                ->action(
                    fn (): Notification => $this->runAction(
                        fn (
                            DynamicServerManager $manager,
                        ) => $manager->increaseDesiredCount(),
                        'Desired count increased and ensured.',
                    ),
                ),
            Action::make('decrease')
                ->label('Decrease desired')
                ->icon('heroicon-m-minus')
                ->color('warning')
                ->visible(
                    fn (): bool => (bool) config(
                        'dynamic-servers.features.manual_scaling',
                        true,
                    ),
                )
                ->requiresConfirmation()
                ->action(
                    fn (): Notification => $this->runAction(
                        fn (
                            DynamicServerManager $manager,
                        ) => $manager->decreaseDesiredCount(),
                        'Desired count decreased and ensured.',
                    ),
                ),
            Action::make('sync')
                ->label('Sync with policy')
                ->icon('heroicon-m-bolt')
                ->action(
                    fn (): Notification => $this->runAction(
                        fn (
                            DynamicServerManager $manager,
                        ) => $manager->syncDesiredCountWithPolicy(),
                        'Desired count recalculated from current queue pressure.',
                    ),
                ),
            Action::make('ensure')
                ->label('Ensure desired count')
                ->icon('heroicon-m-play')
                ->action(
                    fn (): Notification => $this->runAction(
                        fn (
                            DynamicServerManager $manager,
                        ) => $manager->ensureDesiredCount(),
                        'Ensure command dispatched.',
                    ),
                ),
            Action::make('resync')
                ->label('Maintenance resync')
                ->icon('heroicon-m-arrow-path')
                ->color('warning')
                ->requiresConfirmation()
                ->action(
                    fn (): Notification => $this->runAction(
                        fn (
                            DynamicServerManager $manager,
                        ) => $manager->resyncFleet(),
                        'Fleet resync completed.',
                    ),
                ),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            ServerStatsOverview::class,
            QueuePressureWidget::class,
            ServerStatusChartWidget::class,
            HangingServersWidget::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int | array
    {
        return 1;
    }

    protected function getViewData(): array
    {
        $manager = app(DynamicServerManager::class);
        $policy = $manager->activePolicy();
        $pressure = $manager->queuePressure($policy);
        $summary = $manager->statusSummary();

        return [
            'policy' => $policy,
            'pressure' => $pressure,
            'summary' => $summary,
            'recentScaleActions' => DynamicServerActionLog::query()
                ->whereIn('action', [
                    'ensure_desired_count',
                    'maintenance_resync',
                ])
                ->orWhere('action', 'like', '%desired%')
                ->latest()
                ->limit(6)
                ->get(),
        ];
    }

    protected function runAction(
        callable $callback,
        string $successMessage,
    ): Notification {
        try {
            $callback(app(DynamicServerManager::class));

            return Notification::make()
                ->success()
                ->title($successMessage)
                ->send();
        } catch (Throwable $exception) {
            return Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->send();
        }
    }
}
