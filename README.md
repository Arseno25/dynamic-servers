# Dynamic Servers

A Filament 5 control plane for `spatie/laravel-dynamic-servers`.

`arseno25/dynamic-servers` adds an operator-facing UI on top of the Spatie engine so teams can inspect fleet state, review queue pressure, adjust desired capacity, and manage plugin settings from Filament.

## Contents

- [Why this package exists](#why-this-package-exists)
- [What it adds](#what-it-adds)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Scheduling the engine](#scheduling-the-engine)
- [Using the plugin](#using-the-plugin)
- [Permissions](#permissions)
- [Safety model](#safety-model)
- [Troubleshooting](#troubleshooting)
- [Development](#development)
- [License](#license)

## Why this package exists

`spatie/laravel-dynamic-servers` is the lifecycle engine. It decides when servers should be started or stopped and talks to the provider.

This package does not replace that engine. Instead, it adds the missing control-plane pieces that are useful inside an admin panel:

- Filament resource pages for server visibility
- manual scaling and reconciliation actions
- queue-pressure and fleet-health widgets
- plugin-owned settings, policy, and audit-log storage
- operator-safe actions with confirmations and logging

## What it adds

After installation, the plugin registers:

- a **Servers** resource for inspecting dynamic server records
- a **Scaling control** page for manual reconciliation and queue-based scaling visibility
- a **Dynamic server settings** page for plugin configuration
- dashboard widgets for:
  - active fleet stats
  - queue pressure chart
  - server status distribution chart
  - hanging / stale server visibility
- plugin-owned database tables for:
  - `dynamic_server_policies`
  - `dynamic_server_action_logs`
  - `dynamic_server_settings`

## Requirements

- PHP `^8.2`
- Laravel app with Filament 5
- `spatie/laravel-dynamic-servers` configured in the host app
- a supported provider configuration for the Spatie engine

Package constraints:

- `filament/filament:^5.0`
- `spatie/laravel-dynamic-servers:^1.1`
- `spatie/laravel-package-tools:^1.15`

## Installation

Install the plugin and the engine:

```bash
composer require arseno25/dynamic-servers spatie/laravel-dynamic-servers
```

Run the installer:

```bash
php artisan dynamic-servers-plugin:install
```

The installer publishes:

- `config/dynamic-servers.php`
- plugin migrations
- Spatie engine migrations

If you want to publish manually:

```bash
php artisan vendor:publish --provider="Arseno25\DynamicServers\DynamicServersServiceProvider" --tag="dynamic-servers-config"
php artisan vendor:publish --provider="Arseno25\DynamicServers\DynamicServersServiceProvider" --tag="dynamic-servers-migrations"
php artisan vendor:publish --provider="Spatie\DynamicServers\DynamicServersServiceProvider" --tag="dynamic-servers-migrations"
php artisan migrate
```

## Register the plugin

Register the plugin in your Filament panel provider.

```php
use Arseno25\DynamicServers\DynamicServersPlugin;
use Filament\Panel;

public function panel(Panel $panel): Panel
{
    return $panel
        ->default()
        ->id('admin')
        ->path('admin')
        ->login()
        ->plugin(DynamicServersPlugin::make());
}
```

Use `->id(...)` before attaching the plugin so Filament has a stable panel identifier when resources and pages are registered.

## Configuration

The published config file is `config/dynamic-servers.php`.

### Provider configuration

This plugin reads provider settings from the same `dynamic-servers` config namespace used by the Spatie engine.

Current default provider block:

```php
'providers' => [
    'up_cloud' => [
        'class' => UpCloudServerProvider::class,
        'maximum_servers_in_account' => 20,
        'required_options' => [
            'username' => 'UP_CLOUD_USER_NAME',
            'password' => 'UP_CLOUD_PASSWORD',
            'disk_image' => 'UP_CLOUD_DISK_IMAGE_UUID',
        ],
        'options' => [
            'username' => env('UP_CLOUD_USER_NAME'),
            'password' => env('UP_CLOUD_PASSWORD'),
            'disk_image' => env('UP_CLOUD_DISK_IMAGE_UUID'),
        ],
    ],
],
```

Required environment variables:

| Variable | Purpose |
| --- | --- |
| `UP_CLOUD_USER_NAME` | UpCloud API username |
| `UP_CLOUD_PASSWORD` | UpCloud API password |
| `UP_CLOUD_DISK_IMAGE_UUID` | image UUID used to provision new servers |
| `DYNAMIC_SERVERS_UP_CLOUD_MAXIMUM_SERVERS` | provider-side safety limit |

If provider credentials are missing, manual scaling actions fail gracefully with a Filament notification instead of crashing at runtime.

### Plugin settings

The plugin stores overridable UI and policy settings in `dynamic_server_settings`.

Key settings include:

- navigation group
- widget toggles
- polling intervals
- permission names
- default min / max / desired counts
- queue metric mode and queue name
- payload visibility
- logging enablement
- dangerous action toggles

### Defaults and policy

The plugin bootstraps an active policy from config when no policy row exists.

Important defaults:

- `defaults.min_servers`
- `defaults.max_servers`
- `defaults.desired_servers`
- `defaults.wait_time_per_server`
- `defaults.cooldown_seconds`
- `defaults.queue_metric_mode`
- `defaults.queue_name`

## Scheduling the engine

The plugin UI is only one layer. The host application still needs to schedule the Spatie engine commands.

Typical scheduler entries:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('dynamic-servers:monitor')->everyMinute();
Schedule::command('dynamic-servers:hanging')->everyFiveMinutes();
Schedule::command('model:prune', [
    '--model' => [Spatie\DynamicServers\Models\Server::class],
])->daily();
```

What these do:

- `dynamic-servers:monitor` runs your scaling logic and reconciles desired capacity
- `dynamic-servers:hanging` marks stale lifecycle operations as hanging
- `model:prune` removes old stopped / errored server rows based on retention config

## Using the plugin

### 1. Configure the engine

The Spatie engine still needs server-type registration and scaling logic in your host app.

Typical flow:

1. define provider credentials
2. register server types for the engine
3. define how desired count is calculated
4. schedule the monitor command
5. use this plugin for visibility and operator actions

### 2. Review server state

The **Servers** resource shows:

- server name, provider, and type
- lifecycle status badges
- IP data when exposed by provider metadata
- created and status update timestamps
- diagnostics such as hanging state and latest logged action
- recent actions tied to the selected server

### 3. Use scaling control

The **Scaling control** page exposes:

- active policy summary
- queue pressure snapshot
- desired vs provisioned capacity
- warnings and recent scaling activity
- charts for queue pressure and server status distribution

Available header actions:

- **Increase desired**
- **Decrease desired**
- **Sync with policy**
- **Ensure desired count**
- **Maintenance resync**

These actions update plugin policy state first, then delegate reconciliation to the Spatie engine.

### 4. Manage plugin settings

The **Dynamic server settings** page lets operators update:

- navigation and polling
- feature toggles
- permissions
- policy defaults

Those settings are persisted in the database so teams can tune UI behavior without editing config for every small change.

## Permissions

Default ability names:

- `view_dynamic_servers`
- `control_dynamic_servers`
- `manage_dynamic_server_settings`
- `view_dynamic_server_logs`
- `dangerous_dynamic_server_actions`

You can override them in `config/dynamic-servers.php` or through the settings page.

## Safety model

The package is intentionally conservative.

- dangerous actions are hidden unless explicitly enabled
- destructive actions require confirmation
- action outcomes are written to `dynamic_server_action_logs`
- provider payload visibility can be disabled
- delete-record only removes local database rows; it is not a blind infrastructure delete
- manual scaling is blocked if required provider configuration is incomplete

## Troubleshooting

### Scaling action crashes with provider auth errors

Make sure these values are present:

```env
UP_CLOUD_USER_NAME=
UP_CLOUD_PASSWORD=
UP_CLOUD_DISK_IMAGE_UUID=
```

Then clear config cache:

```bash
php artisan optimize:clear
```

### Plugin pages do not appear in Filament

Check:

- the plugin is registered in the correct panel provider
- the panel has an `id()` before the plugin is attached
- the authenticated user has the required abilities

### Buttons are visible but actions are blocked

Review:

- `features.manual_scaling`
- `safety.allow_dangerous_actions`
- permission mapping in `permissions.*`
- provider configuration in `config/dynamic-servers.php`

### No server activity is visible

Verify the host app has actually scheduled the engine commands:

```bash
php artisan dynamic-servers:monitor
php artisan dynamic-servers:list
php artisan dynamic-servers:hanging
```

## Development

From `packages/dynamic-servers`:

```bash
composer install
composer lint
composer analyse
composer test
```

Available scripts:

| Command | Description |
| --- | --- |
| `composer lint` | run Pint |
| `composer analyse` | run PHPStan |
| `composer test` | run Pest |
| `composer test:lint` | run Pint in test mode |

## License

MIT
