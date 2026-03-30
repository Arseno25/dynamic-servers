<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Support;

use Arseno25\DynamicServers\Models\DynamicServerSetting;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;

class Permissions
{
    public const VIEW = 'view';

    public const CONTROL = 'control';

    public const MANAGE_SETTINGS = 'manage_settings';

    public const VIEW_LOGS = 'view_logs';

    public const DANGEROUS = 'dangerous';

    public static function ability(string $key): string
    {
        return (string) DynamicServerSetting::getValue(
            "permissions.{$key}",
            config("dynamic-servers.permissions.{$key}")
        );
    }

    public static function allows(string $key, ?Authenticatable $user = null): bool
    {
        $user ??= Filament::auth()->user() ?? auth()->user();

        if (! $user) {
            return false;
        }

        return (bool) $user->can(static::ability($key));
    }

    public static function allowsDangerousActions(?Authenticatable $user = null): bool
    {
        return (bool) DynamicServerSetting::getValue(
            'safety.allow_dangerous_actions',
            config('dynamic-servers.safety.allow_dangerous_actions', false)
        ) && static::allows(static::DANGEROUS, $user);
    }
}
