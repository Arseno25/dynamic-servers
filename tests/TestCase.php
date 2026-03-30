<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Tests;

use Arseno25\DynamicServers\DynamicServersPlugin;
use Arseno25\DynamicServers\DynamicServersServiceProvider;
use Arseno25\DynamicServers\Tests\Fixtures\TestUser;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\Facades\Filament;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Panel;
use Filament\PanelRegistry;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Spatie\DynamicServers\DynamicServersServiceProvider as EngineServiceProvider;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpPanel();
    }

    protected function getPackageProviders($app)
    {
        return [
            ActionsServiceProvider::class,
            BladeIconsServiceProvider::class,
            FilamentServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            LivewireServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            SupportServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            EngineServiceProvider::class,
            DynamicServersServiceProvider::class,
        ];
    }

    public function getEnvironmentSetUp($app): void
    {
        $app['config']->set(
            'app.key',
            'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
        );
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        $app['config']->set('auth.guards.web', [
            'driver' => 'session',
            'provider' => 'users',
        ]);
        $app['config']->set('auth.providers.users', [
            'driver' => 'eloquent',
            'model' => TestUser::class,
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadMigrationsFrom(
            __DIR__ .
                '/../vendor/spatie/laravel-dynamic-servers/database/migrations',
        );

        $this->app['db']
            ->connection()
            ->getSchemaBuilder()
            ->create('jobs', function (Blueprint $table): void {
                $table->id();
                $table->string('queue')->index();
                $table->longText('payload');
                $table->unsignedTinyInteger('attempts');
                $table->unsignedInteger('reserved_at')->nullable();
                $table->unsignedInteger('available_at');
                $table->unsignedInteger('created_at');
            });

        $this->app['db']
            ->connection()
            ->getSchemaBuilder()
            ->create('dynamic_server_policies', function (
                Blueprint $table,
            ): void {
                $table->id();
                $table->string('name');
                $table->string('mode')->default('automatic');
                $table->string('queue_metric_mode')->default('database_jobs');
                $table->string('queue_name')->nullable();
                $table->unsignedInteger('min_servers')->default(0);
                $table->unsignedInteger('max_servers')->default(10);
                $table->unsignedInteger('desired_servers')->default(0);
                $table->unsignedInteger('wait_time_per_server')->default(10);
                $table->unsignedInteger('cooldown_seconds')->default(60);
                $table->timestamp('last_scaled_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

        $this->app['db']
            ->connection()
            ->getSchemaBuilder()
            ->create('dynamic_server_action_logs', function (
                Blueprint $table,
            ): void {
                $table->id();
                $table->string('action');
                $table->string('server_name')->nullable();
                $table->string('actor_type')->nullable();
                $table->string('actor_id')->nullable();
                $table->string('status');
                $table->text('message')->nullable();
                $table->json('payload')->nullable();
                $table->timestamps();
            });

        $this->app['db']
            ->connection()
            ->getSchemaBuilder()
            ->create('dynamic_server_settings', function (
                Blueprint $table,
            ): void {
                $table->id();
                $table->json('settings')->nullable();
                $table->timestamps();
            });
    }

    protected function setUpPanel(): void
    {
        $panel = Panel::make()->default()->id('admin')->path('admin')->login();

        $panel->plugin(DynamicServersPlugin::make());

        app(PanelRegistry::class)->register($panel);

        Filament::setCurrentPanel($panel);
    }

    protected function actingAsAbilities(array $abilities): TestUser
    {
        $user = new TestUser;
        $user->abilities = $abilities;

        auth()->setUser($user);

        return $user;
    }
}
