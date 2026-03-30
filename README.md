# Dynamic Servers

Filament control plane for `spatie/laravel-dynamic-servers`.

`arseno25/dynamic-servers` is a Filament 5 panel plugin that adds an operator-facing control plane on top of `spatie/laravel-dynamic-servers`. It is designed for applications that already use the Spatie engine and want a clean Filament interface for visibility, control, and plugin-level persistence.

This package is not a replacement for the Spatie engine. The engine remains responsible for dynamic server lifecycle orchestration. This package focuses on the panel layer.

## Table of Contents

- [Overview](#overview)
- [What This Package Provides](#what-this-package-provides)
- [Requirements](#requirements)
- [Installation](#installation)
- [Registering the Plugin](#registering-the-plugin)
- [Published Assets](#published-assets)
- [Plugin-Owned Tables](#plugin-owned-tables)
- [Registered Filament Components](#registered-filament-components)
- [Configuration](#configuration)
- [Architecture and Scope](#architecture-and-scope)
- [Usage Notes](#usage-notes)
- [License](#license)

## Overview

`arseno25/dynamic-servers` adds a Filament-facing control plane for teams operating dynamic infrastructure through `spatie/laravel-dynamic-servers`.

It gives you a dedicated panel surface for:

- reviewing dynamic server records
- exposing scaling-related pages in Filament
- rendering operator-facing monitoring widgets
- persisting plugin-specific policies, settings, and action logs

## What This Package Provides

At a high level, this package provides:

- a Filament resource for server records
- dedicated panel pages for scaling control and plugin settings
- dashboard widgets for operational visibility
- plugin-owned database tables for policies, settings, and action logs

## Requirements

- PHP `^8.2`
- Filament 5
- `spatie/laravel-dynamic-servers`

## Installation

Install the plugin:

```bash
composer require arseno25/dynamic-servers
```

`spatie/laravel-dynamic-servers` is installed automatically because it is a package dependency of `arseno25/dynamic-servers`.

Run the install command:

```bash
php artisan dynamic-servers-plugin:install
```

This publishes the package configuration and migrations required by the plugin and the Spatie engine integration.

## Registering the Plugin

Register the plugin in your Filament panel provider:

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

Key classes:

| Type | Class |
| --- | --- |
| Plugin | `Arseno25\DynamicServers\DynamicServersPlugin` |
| Service provider | `Arseno25\DynamicServers\DynamicServersServiceProvider` |

## Published Assets

### Configuration File

The package publishes:

```text
config/dynamic-servers.php
```

### Plugin Migrations

The package includes the following plugin migrations:

- `create_dynamic_server_policies_table`
- `create_dynamic_server_action_logs_table`
- `create_dynamic_server_settings_table`

### Manual Publishing

If you want to publish assets manually instead of using the install command:

```bash
php artisan vendor:publish --provider="Arseno25\\DynamicServers\\DynamicServersServiceProvider" --tag="dynamic-servers-config"
php artisan vendor:publish --provider="Arseno25\\DynamicServers\\DynamicServersServiceProvider" --tag="dynamic-servers-migrations"
php artisan vendor:publish --provider="Spatie\\DynamicServers\\DynamicServersServiceProvider" --tag="dynamic-servers-migrations"
php artisan migrate
```

## Plugin-Owned Tables

This package owns the following tables:

| Table | Purpose |
| --- | --- |
| `dynamic_server_policies` | Stores plugin-side scaling policy data |
| `dynamic_server_action_logs` | Stores logged panel and operator actions |
| `dynamic_server_settings` | Stores persisted plugin settings |

## Registered Filament Components

### Resource

- `ServerResource`

### Pages

- `ScalingControl`
- `DynamicServersSettings`

### Widgets

- `ServerStatsOverview`
- `QueuePressureWidget`
- `ServerStatusChartWidget`
- `HangingServersWidget`

## Configuration

All package configuration is defined through:

```php
config/dynamic-servers.php
```

This file is the main integration point for the plugin and should be reviewed together with your `spatie/laravel-dynamic-servers` setup.

## Architecture and Scope

This package has a deliberately narrow scope.

`spatie/laravel-dynamic-servers` remains responsible for:

- server lifecycle orchestration
- reconciliation logic
- provider communication
- engine-side dynamic server behavior

`arseno25/dynamic-servers` is responsible for:

- Filament panel integration
- operator-facing resources, pages, and widgets
- plugin-level configuration persistence
- policy persistence
- action log persistence

This separation keeps the infrastructure engine independent from the control-plane UI.

## Usage Notes

This package is best understood as the Filament layer that sits on top of the Spatie engine.

A typical host application flow is:

1. install `arseno25/dynamic-servers`
2. run the package installer or publish assets manually
3. review and complete the underlying `spatie/laravel-dynamic-servers` configuration
4. register the Filament plugin
5. use the registered resource, pages, and widgets inside your panel

## License

MIT
