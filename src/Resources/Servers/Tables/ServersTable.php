<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Resources\Servers\Tables;

use Arseno25\DynamicServers\Services\DynamicServerManager;
use Arseno25\DynamicServers\Support\Permissions;
use Arseno25\DynamicServers\Support\StatusBadge;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Spatie\DynamicServers\Enums\ServerStatus;
use Spatie\DynamicServers\Models\Server;
use Throwable;

class ServersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->poll(config('dynamic-servers.polling.server_resource', '15s'))
            ->columns([
                TextColumn::make('name')->searchable()->copyable(),
                TextColumn::make('provider')->badge()->searchable(),
                TextColumn::make('type')->label('Type')->badge()->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(
                        fn (
                            ServerStatus | string | null $state,
                        ): string => StatusBadge::label($state),
                    )
                    ->color(
                        fn (
                            ServerStatus | string | null $state,
                        ): string => StatusBadge::color($state),
                    )
                    ->icon(
                        fn (
                            ServerStatus | string | null $state,
                        ): string => StatusBadge::icon($state),
                    ),
                TextColumn::make('ip_address')
                    ->label('IP address')
                    ->state(
                        fn (Server $record): ?string => $record->meta('ip') ??
                            ($record->meta('ipv4') ??
                                $record->meta('public_ip')),
                    )
                    ->placeholder('Unavailable'),
                TextColumn::make('created_at')->dateTime()->toggleable(),
                TextColumn::make('started_at')
                    ->state(
                        fn (Server $record): mixed => StatusBadge::normalizeEnum(
                            $record->status,
                        ) === ServerStatus::Running
                            ? $record->status_updated_at
                            : null,
                    )
                    ->label('Started at')
                    ->dateTime()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('stopped_at')
                    ->state(
                        fn (Server $record): mixed => in_array(
                            StatusBadge::normalizeEnum($record->status),
                            [ServerStatus::Stopped, ServerStatus::Deleted],
                            true,
                        )
                            ? $record->status_updated_at
                            : null,
                    )
                    ->label('Stopped at')
                    ->dateTime()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('status_updated_at')
                    ->label('Last update')
                    ->dateTime()
                    ->since(),
                IconColumn::make('is_hanging')
                    ->label('Health')
                    ->state(
                        fn (Server $record): bool => StatusBadge::normalizeEnum(
                            $record->status,
                        ) === ServerStatus::Hanging ||
                            $record->isProbablyHanging(),
                    )
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('status')->options(
                    collect(ServerStatus::cases())
                        ->mapWithKeys(
                            fn (ServerStatus $status): array => [
                                $status->value => StatusBadge::label($status),
                            ],
                        )
                        ->all(),
                ),
                SelectFilter::make('provider')->options(
                    fn (): array => Server::query()
                        ->distinct()
                        ->pluck('provider', 'provider')
                        ->filter()
                        ->all(),
                ),
                SelectFilter::make('type')->options(
                    fn (): array => Server::query()
                        ->distinct()
                        ->pluck('type', 'type')
                        ->filter()
                        ->all(),
                ),
            ])
            ->emptyStateHeading(
                config('dynamic-servers.ui.empty_state_heading'),
            )
            ->emptyStateDescription(
                config('dynamic-servers.ui.empty_state_description'),
            )
            ->actions([
                ViewAction::make(),
                Action::make('refresh')
                    ->label('Refresh')
                    ->icon('heroicon-m-arrow-path')
                    ->action(
                        fn (Server $record): Notification => self::runAction(
                            'refresh_server',
                            fn (
                                DynamicServerManager $manager,
                            ) => $manager->refreshServerState($record),
                            $record,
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
                        fn (Server $record): Notification => self::runAction(
                            'reboot_server',
                            fn (
                                DynamicServerManager $manager,
                            ) => $manager->rebootServer($record),
                            $record,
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
                        fn (Server $record): Notification => self::runAction(
                            'stop_server',
                            fn (
                                DynamicServerManager $manager,
                            ) => $manager->stopServer($record),
                            $record,
                            'Stop request queued.',
                        ),
                    ),
                Action::make('openProvider')
                    ->label('Provider reference')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->url(
                        fn (Server $record): ?string => app(
                            DynamicServerManager::class,
                        )->openProviderUrl($record),
                        shouldOpenInNewTab: true,
                    )
                    ->visible(
                        fn (Server $record): bool => filled(
                            app(DynamicServerManager::class)->openProviderUrl(
                                $record,
                            ),
                        ),
                    ),
                Action::make('deleteRecord')
                    ->label('Delete record')
                    ->icon('heroicon-m-trash')
                    ->color('danger')
                    ->visible(
                        fn (Server $record): bool => app(
                            DynamicServerManager::class,
                        )->canDeleteRecord($record),
                    )
                    ->requiresConfirmation()
                    ->action(
                        fn (Server $record): Notification => self::runAction(
                            'delete_server_record',
                            fn (
                                DynamicServerManager $manager,
                            ) => $manager->deleteServerRecord($record),
                            $record,
                            'Local record deleted.',
                        ),
                    ),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    BulkAction::make('refreshSelected')
                        ->label('Refresh selected')
                        ->icon('heroicon-m-arrow-path')
                        ->action(function (Collection $records): Notification {
                            $records->each(
                                fn (Server $record) => app(
                                    DynamicServerManager::class,
                                )->refreshServerState($record),
                            );

                            return Notification::make()
                                ->success()
                                ->title('Selected servers refreshed.')
                                ->send();
                        }),
                ]),
            ]);
    }

    protected static function runAction(
        string $action,
        callable $callback,
        Server $record,
        string $successMessage,
    ): Notification {
        try {
            app(DynamicServerManager::class)->safeCall(
                $callback,
                $action,
                $record,
            );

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
