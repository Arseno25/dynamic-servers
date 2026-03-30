<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Widgets;

use Arseno25\DynamicServers\Models\DynamicServerActionLog;
use Arseno25\DynamicServers\Support\Permissions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\Support\Htmlable;

class RecentServerActionsWidget extends TableWidget
{
    public ?string $serverName = null;

    protected int | string | array $columnSpan = 'full';

    protected function getTableHeading(): string | Htmlable | null
    {
        return $this->serverName === null
            ? 'Recent server actions'
            : "Recent actions for {$this->serverName}";
    }

    protected function getTableEmptyStateHeading(): ?string
    {
        return 'No recent server actions';
    }

    protected function getTableEmptyStateDescription(): ?string
    {
        return 'Lifecycle events, operator actions, and failures will appear here once activity is recorded.';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                DynamicServerActionLog::query()
                    ->when(
                        $this->serverName,
                        fn ($query, string $serverName) => $query->where(
                            'server_name',
                            $serverName,
                        ),
                    )
                    ->latest(),
            )
            ->defaultPaginationPageOption(5)
            ->poll(config('dynamic-servers.polling.widgets', '20s'))
            ->columns([
                TextColumn::make('action')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('message')->limit(70)->wrap()->grow(),
                TextColumn::make('server_name')
                    ->label('Server')
                    ->placeholder('System'),
                TextColumn::make('created_at')->dateTime()->since(),
            ]);
    }

    public static function canView(): bool
    {
        return Permissions::allows(Permissions::VIEW_LOGS) &&
            (bool) config(
                'dynamic-servers.features.widgets.recent_actions',
                true,
            );
    }
}
