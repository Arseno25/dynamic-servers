<?php

declare(strict_types=1);

it('loads merged plugin config', function (): void {
    expect(config('dynamic-servers.navigation.group'))->toBe('Infrastructure')
        ->and(config('dynamic-servers.permissions.view'))->toBe('view_dynamic_servers')
        ->and(config('dynamic-servers.defaults.max_servers'))->toBe(10)
        ->and(config('dynamic-servers.jobs.create_server'))->not()->toBeNull();
});
