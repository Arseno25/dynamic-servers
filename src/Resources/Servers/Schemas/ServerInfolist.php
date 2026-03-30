<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Resources\Servers\Schemas;

use Arseno25\DynamicServers\Models\DynamicServerActionLog;
use Arseno25\DynamicServers\Models\DynamicServerSetting;
use Arseno25\DynamicServers\Support\StatusBadge;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;
use Spatie\DynamicServers\Enums\ServerStatus;
use Spatie\DynamicServers\Models\Server;

class ServerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Overview')
                ->schema([
                    TextEntry::make('name')->label('Server name'),
                    TextEntry::make('provider'),
                    TextEntry::make('type')->label('Server type'),
                    TextEntry::make('status')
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
                    TextEntry::make('created_at')->dateTime()->since(),
                    TextEntry::make('status_updated_at')
                        ->label('Last lifecycle update')
                        ->dateTime(),
                    TextEntry::make('reboot_requested_at')
                        ->dateTime()
                        ->placeholder('Never'),
                    TextEntry::make('ip_address')
                        ->state(
                            fn (Server $record): ?string => $record->meta(
                                'ip',
                            ) ??
                                ($record->meta('ipv4') ??
                                    $record->meta('public_ip')),
                        )
                        ->placeholder('Unavailable'),
                ])
                ->columns(2),
            Section::make('Diagnostics')
                ->schema([
                    IconEntry::make('is_hanging')
                        ->label('Hanging / stale')
                        ->state(
                            fn (
                                Server $record,
                            ): bool => StatusBadge::normalizeEnum(
                                $record->status,
                            ) === ServerStatus::Hanging ||
                                $record->isProbablyHanging(),
                        )
                        ->boolean(),
                    TextEntry::make('exception_class')->placeholder('None'),
                    TextEntry::make('exception_message')
                        ->placeholder('None')
                        ->columnSpanFull(),
                    TextEntry::make('last_action_at')
                        ->label('Last recorded action')
                        ->state(
                            fn (Server $record): ?string => (function () use (
                                $record,
                            ): ?string {
                                $lastActionAt = DynamicServerActionLog::query()
                                    ->where('server_name', $record->name)
                                    ->latest()
                                    ->value('created_at');

                                if ($lastActionAt instanceof Carbon) {
                                    return $lastActionAt->toDateTimeString();
                                }

                                return is_string($lastActionAt)
                                    ? $lastActionAt
                                    : null;
                            })(),
                        )
                        ->dateTime()
                        ->placeholder('No actions logged yet'),
                    TextEntry::make('safety_note')
                        ->label('Safety note')
                        ->state(
                            'Reboot, stop, and delete operations are guarded and logged. Started / stopped timestamps reflect the last status transition held by the Spatie engine.',
                        )
                        ->columnSpanFull(),
                ])
                ->columns(2),
            Section::make('Provider payload snapshot')
                ->visible(
                    fn (): bool => (bool) DynamicServerSetting::getValue(
                        'ui.show_provider_payload_details',
                        config(
                            'dynamic-servers.ui.show_provider_payload_details',
                            true,
                        ),
                    ),
                )
                ->schema([
                    KeyValueEntry::make('configuration')
                        ->label('Configuration')
                        ->state(
                            fn (
                                Server $record,
                            ): array => $record->configuration ?? [],
                        ),
                    KeyValueEntry::make('meta')
                        ->label('Metadata')
                        ->state(
                            fn (Server $record): array => $record->meta ?? [],
                        ),
                ])
                ->columns(2),
        ]);
    }
}
