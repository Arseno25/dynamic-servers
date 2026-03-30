<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Commands;

use Arseno25\DynamicServers\DynamicServersPlugin;
use Arseno25\DynamicServers\DynamicServersServiceProvider;
use Illuminate\Console\Command;
use Spatie\DynamicServers\DynamicServersServiceProvider as EngineServiceProvider;

class InstallCommand extends Command
{
    protected $signature = 'dynamic-servers-plugin:install {--no-migrate : Skip running migrations after publishing}';

    protected $description = 'Install the Arseno25 Dynamic Servers Filament plugin.';

    public function handle(): int
    {
        $this->components->info('Publishing merged dynamic-servers config...');

        $this->call('vendor:publish', [
            '--provider' => DynamicServersServiceProvider::class,
            '--tag' => 'dynamic-servers-config',
            '--force' => true,
        ]);

        $this->components->info('Publishing plugin migrations...');

        $this->call('vendor:publish', [
            '--provider' => DynamicServersServiceProvider::class,
            '--tag' => 'dynamic-servers-migrations',
        ]);

        if (class_exists(EngineServiceProvider::class)) {
            $this->components->info('Publishing Spatie engine migrations...');

            $this->call('vendor:publish', [
                '--provider' => EngineServiceProvider::class,
                '--tag' => 'dynamic-servers-migrations',
            ]);
        }

        if (
            ! $this->option('no-migrate') &&
            $this->confirm('Run database migrations now?', true)
        ) {
            $this->call('migrate');
        }

        $this->newLine();
        $this->components->info('Next steps');
        $this->line(
            '1. Configure your server providers inside config/dynamic-servers.php.',
        );
        $this->line('2. Register the plugin in your PanelProvider:');
        $this->line('   ->plugin(' . DynamicServersPlugin::class . '::make())');
        $this->line(
            '3. Schedule the Spatie monitor and cleanup commands in your host application.',
        );

        return self::SUCCESS;
    }
}
