<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Resources\Servers\Pages;

use Arseno25\DynamicServers\Resources\Servers\ServerResource;
use Arseno25\DynamicServers\Services\DynamicServerManager;
use Arseno25\DynamicServers\Support\Permissions;
use Arseno25\DynamicServers\Widgets\RecentServerActionsWidget;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;
use Spatie\DynamicServers\Models\Server;
use Throwable;

class ViewServer extends ViewRecord
{
    protected static string $resource = ServerResource::class;

    public function getHeading(): string | Htmlable
    {
        /** @var Server $record */
        $record = $this->getRecord();

        return $record->name;
    }

    public function getSubheading(): string | Htmlable | null
    {
        /** @var Server $record */
        $record = $this->getRecord();

        return "Provider {$record->provider} · Type {$record->type} · Status {$record->status->value}";
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh')
                ->label('Refresh state')
                ->icon('heroicon-m-arrow-path')
                ->action(
                    fn (): Notification => $this->runManagerAction(
                        'refresh_server',
                        fn (
                            DynamicServerManager $manager,
                        ) => $manager->refreshServerState($this->getRecord()),
                        'Server state refreshed.',
                    ),
                ),
            Action::make('reboot')
                ->label('Reboot')
                ->icon('heroicon-m-arrow-path-rounded-square')
                ->color('warning')
                ->visible(
                    fn (): bool => Permissions::allows(Permissions::CONTROL),
                )
                ->requiresConfirmation()
                ->action(
                    fn (): Notification => $this->runManagerAction(
                        'reboot_server',
                        fn (
                            DynamicServerManager $manager,
                        ) => $manager->rebootServer($this->getRecord()),
                        'Reboot request queued.',
                    ),
                ),
            Action::make('stop')
                ->label('Stop')
                ->icon('heroicon-m-stop-circle')
                ->color('warning')
                ->visible(
                    fn (): bool => Permissions::allows(Permissions::CONTROL),
                )
                ->requiresConfirmation()
                ->action(
                    fn (): Notification => $this->runManagerAction(
                        'stop_server',
                        fn (
                            DynamicServerManager $manager,
                        ) => $manager->stopServer($this->getRecord()),
                        'Stop request queued.',
                    ),
                ),
            Action::make('deleteRecord')
                ->label('Delete record')
                ->icon('heroicon-m-trash')
                ->color('danger')
                ->visible(
                    fn (): bool => app(
                        DynamicServerManager::class,
                    )->canDeleteRecord($this->getRecord()),
                )
                ->requiresConfirmation()
                ->action(
                    fn (): Notification => $this->runManagerAction(
                        'delete_server_record',
                        fn (
                            DynamicServerManager $manager,
                        ) => $manager->deleteServerRecord($this->getRecord()),
                        'Local server record deleted.',
                        shouldRedirect: true,
                    ),
                ),
        ];
    }

    protected function getFooterWidgets(): array
    {
        /** @var Server $record */
        $record = $this->getRecord();

        return [
            RecentServerActionsWidget::make([
                'serverName' => $record->name,
            ]),
        ];
    }

    public function getFooterWidgetsColumns(): int | array
    {
        return 1;
    }

    protected function runManagerAction(
        string $action,
        callable $callback,
        string $successMessage,
        bool $shouldRedirect = false,
    ): Notification {
        try {
            app(DynamicServerManager::class)->safeCall(
                $callback,
                $action,
                $this->getRecord(),
            );

            if ($shouldRedirect) {
                $this->redirect(ServerResource::getUrl());
            }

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
