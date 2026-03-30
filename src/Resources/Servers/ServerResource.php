<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Resources\Servers;

use Arseno25\DynamicServers\Resources\Servers\Pages\ListServers;
use Arseno25\DynamicServers\Resources\Servers\Pages\ViewServer;
use Arseno25\DynamicServers\Resources\Servers\Schemas\ServerInfolist;
use Arseno25\DynamicServers\Resources\Servers\Tables\ServersTable;
use Arseno25\DynamicServers\Support\Navigation;
use Arseno25\DynamicServers\Support\Permissions;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Spatie\DynamicServers\Models\Server;

class ServerResource extends Resource
{
    protected static ?string $model = Server::class;

    public static function getNavigationGroup(): ?string
    {
        return Navigation::group();
    }

    public static function getNavigationIcon(): string
    {
        return Navigation::icon();
    }

    public static function getNavigationSort(): ?int
    {
        return Navigation::sort('servers', 40);
    }

    public static function canViewAny(): bool
    {
        return Permissions::allows(Permissions::VIEW);
    }

    public static function canView(Model $record): bool
    {
        return Permissions::allows(Permissions::VIEW);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return ServersTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ServerInfolist::configure($schema);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServers::route('/'),
            'view' => ViewServer::route('/{record}'),
        ];
    }
}
