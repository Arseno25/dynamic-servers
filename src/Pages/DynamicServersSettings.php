<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Pages;

use Arseno25\DynamicServers\Models\DynamicServerSetting;
use Arseno25\DynamicServers\Support\Navigation;
use Arseno25\DynamicServers\Support\Permissions;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DynamicServersSettings extends Page
{
    use InteractsWithForms;

    protected string $view = 'dynamic-servers::pages.settings';

    protected static ?string $navigationLabel = 'Dynamic server settings';

    public ?array $data = [];

    public static function getNavigationGroup(): ?string
    {
        return Navigation::group();
    }

    public static function getNavigationIcon(): string
    {
        return 'heroicon-o-cog-6-tooth';
    }

    public static function getNavigationSort(): ?int
    {
        return Navigation::sort('settings', 49);
    }

    public static function canAccess(): bool
    {
        return Permissions::allows(Permissions::MANAGE_SETTINGS);
    }

    public function mount(): void
    {
        $this->getSchema('form')?->fill($this->getSettingsPayload());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Navigation and polling')
                ->schema([
                    TextInput::make('navigation.group')->required(),
                    TextInput::make('polling.server_resource')->required(),
                    TextInput::make('polling.widgets')->required(),
                    TextInput::make('polling.scaling_control')->required(),
                ])
                ->columns(2),
            Section::make('Feature toggles')
                ->schema([
                    Toggle::make('features.manual_scaling'),
                    Toggle::make('features.widgets.stats_overview'),
                    Toggle::make('features.widgets.queue_pressure'),
                    Toggle::make('features.widgets.recent_actions'),
                    Toggle::make('features.widgets.hanging_servers'),
                    Toggle::make('ui.show_provider_payload_details'),
                    Toggle::make('logging.enabled'),
                    Toggle::make('safety.allow_dangerous_actions'),
                ])
                ->columns(2),
            Section::make('Permissions')
                ->schema([
                    TextInput::make('permissions.view')->required(),
                    TextInput::make('permissions.control')->required(),
                    TextInput::make('permissions.manage_settings')->required(),
                    TextInput::make('permissions.view_logs')->required(),
                    TextInput::make('permissions.dangerous')->required(),
                ])
                ->columns(2),
            Section::make('Defaults')
                ->schema([
                    TextInput::make('defaults.min_servers')
                        ->numeric()
                        ->required(),
                    TextInput::make('defaults.max_servers')
                        ->numeric()
                        ->required(),
                    TextInput::make('defaults.desired_servers')
                        ->numeric()
                        ->required(),
                    TextInput::make('defaults.wait_time_per_server')
                        ->numeric()
                        ->required(),
                    TextInput::make('defaults.cooldown_seconds')
                        ->numeric()
                        ->required(),
                    TextInput::make('defaults.queue_metric_mode')->required(),
                    TextInput::make('defaults.queue_name'),
                ])
                ->columns(2),
        ]);
    }

    public function save(): void
    {
        DynamicServerSetting::instance()->merge(
            $this->getSchema('form')?->getState() ?? [],
        );

        Notification::make()
            ->success()
            ->title('Dynamic server settings saved.')
            ->send();
    }

    protected function getSettingsPayload(): array
    {
        return array_replace_recursive(
            config('dynamic-servers'),
            DynamicServerSetting::instance()->settings ?? [],
        );
    }
}
