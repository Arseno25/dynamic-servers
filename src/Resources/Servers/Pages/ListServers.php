<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Resources\Servers\Pages;

use Arseno25\DynamicServers\Pages\ScalingControl;
use Arseno25\DynamicServers\Resources\Servers\ServerResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListServers extends ListRecords
{
    protected static string $resource = ServerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('scaling')
                ->label('Scaling control')
                ->icon('heroicon-m-adjustments-horizontal')
                ->url(ScalingControl::getUrl()),
            Action::make('refresh')
                ->label('Refresh')
                ->icon('heroicon-m-arrow-path')
                ->dispatch('refresh-page'),
        ];
    }
}
