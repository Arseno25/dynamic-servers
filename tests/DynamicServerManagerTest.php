<?php

declare(strict_types=1);

use Arseno25\DynamicServers\Services\DynamicServerManager;
use Illuminate\Support\Facades\DB;
use Spatie\DynamicServers\Enums\ServerStatus;
use Spatie\DynamicServers\Models\Server;

it(
    'marks stale transitional servers as hanging during refresh',
    function (): void {
        DB::table('dynamic_servers')->insert([
            'name' => 'srv-starting-1',
            'type' => 'default',
            'configuration' => json_encode([]),
            'provider' => 'up_cloud',
            'status' => ServerStatus::Starting->value,
            'status_updated_at' => now()->subMinutes(30),
            'reboot_requested_at' => null,
            'meta' => json_encode([]),
            'exception_class' => null,
            'exception_message' => null,
            'exception_trace' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $server = Server::query()->firstOrFail();

        $refreshed = app(DynamicServerManager::class)->refreshServerState(
            $server,
        );

        expect($refreshed->status)->toBe(ServerStatus::Hanging);
    },
);

it('reads database queue pressure when jobs exist', function (): void {
    DB::table('jobs')->insert([
        [
            'queue' => 'default',
            'payload' => '{}',
            'attempts' => 0,
            'available_at' => 0,
            'created_at' => 0,
        ],
        [
            'queue' => 'default',
            'payload' => '{}',
            'attempts' => 0,
            'available_at' => 0,
            'created_at' => 0,
        ],
    ]);

    $pressure = app(DynamicServerManager::class)->queuePressure();

    expect($pressure['value'])
        ->toBe(2)
        ->and($pressure['mode'])
        ->toBe('database_jobs');
});

it(
    'fails gracefully when scaling provider credentials are missing',
    function (): void {
        config()->set(
            'dynamic-servers.providers.up_cloud.options.username',
            null,
        );
        config()->set(
            'dynamic-servers.providers.up_cloud.options.password',
            null,
        );
        config()->set(
            'dynamic-servers.providers.up_cloud.options.disk_image',
            null,
        );

        expect(
            fn () => app(DynamicServerManager::class)->increaseDesiredCount(),
        )->toThrow(
            RuntimeException::class,
            'Dynamic server provider [up_cloud] is not configured.',
        );

        expect(Server::query()->count())->toBe(0);
    },
);

it('passes the manager instance into safeCall callbacks', function (): void {
    $manager = app(DynamicServerManager::class);

    $result = $manager->safeCall(
        fn (
            DynamicServerManager $receivedManager,
        ): string => $receivedManager === $manager ? 'ok' : 'mismatch',
        'test_safe_call',
    );

    expect($result)->toBe('ok');
});
