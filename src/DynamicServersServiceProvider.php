<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers;

use Arseno25\DynamicServers\Commands\InstallCommand;
use Arseno25\DynamicServers\Services\DynamicServerActionLogger;
use Arseno25\DynamicServers\Services\DynamicServerManager;
use Arseno25\DynamicServers\Services\DynamicServerPolicyResolver;
use Arseno25\DynamicServers\Services\QueuePressureResolver;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class DynamicServersServiceProvider extends PackageServiceProvider
{
    public static string $name = 'dynamic-servers';

    public function configurePackage(Package $package): void
    {
        $package
            ->name(static::$name)
            ->hasConfigFile()
            ->hasViews()
            ->hasMigrations([
                'create_dynamic_server_policies_table',
                'create_dynamic_server_action_logs_table',
                'create_dynamic_server_settings_table',
            ])
            ->hasCommand(InstallCommand::class);
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(
            'arseno25.dynamic-servers',
            DynamicServers::class,
        );
        $this->app->singleton(DynamicServers::class);
        $this->app->singleton(DynamicServersPlugin::class);
        $this->app->singleton(DynamicServerActionLogger::class);
        $this->app->singleton(DynamicServerPolicyResolver::class);
        $this->app->singleton(QueuePressureResolver::class);
        $this->app->singleton(DynamicServerManager::class);
    }
}
