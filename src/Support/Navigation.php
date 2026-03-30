<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Support;

use Arseno25\DynamicServers\Models\DynamicServerSetting;

class Navigation
{
    public static function group(): string
    {
        return (string) DynamicServerSetting::getValue('navigation.group', config('dynamic-servers.navigation.group', 'Infrastructure'));
    }

    public static function icon(): string
    {
        return (string) config('dynamic-servers.navigation.icon', 'heroicon-o-server-stack');
    }

    public static function sort(string $key, int $default): int
    {
        return (int) config("dynamic-servers.navigation.sort.{$key}", $default);
    }
}
