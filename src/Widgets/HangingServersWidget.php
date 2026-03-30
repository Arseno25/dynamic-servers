<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Widgets;

use Arseno25\DynamicServers\Resources\Servers\ServerResource;
use Arseno25\DynamicServers\Services\DynamicServerManager;
use Arseno25\DynamicServers\Support\Permissions;
use Arseno25\DynamicServers\Support\StatusBadge;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class HangingServersWidget extends TableWidget
{
    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(app(DynamicServerManager::class)->hangingServersQuery())
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('name')->url(
                    fn ($record): string => ServerResource::getUrl('view', [
                        'record' => $record,
                    ]),
                ),
                TextColumn::make('provider')->badge(),
                TextColumn::make('type')->badge(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(
                        fn ($state): string => StatusBadge::label($state),
                    )
                    ->color(fn ($state): string => StatusBadge::color($state))
                    ->icon(fn ($state): string => StatusBadge::icon($state)),
                TextColumn::make('status_updated_at')->dateTime()->since(),
            ]);
    }

    public static function canView(): bool
    {
        return Permissions::allows(Permissions::VIEW) &&
            (bool) config(
                'dynamic-servers.features.widgets.hanging_servers',
                true,
            );
    }
}
