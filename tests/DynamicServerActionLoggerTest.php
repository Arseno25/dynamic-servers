<?php

declare(strict_types=1);

use Arseno25\DynamicServers\Models\DynamicServerActionLog;
use Arseno25\DynamicServers\Services\DynamicServerActionLogger;
use Illuminate\Support\Facades\DB;
use Spatie\DynamicServers\Enums\ServerStatus;
use Spatie\DynamicServers\Models\Server;

it('stores action log records with payload context', function (): void {
    DB::table('dynamic_servers')->insert([
        'name' => 'srv-running-1',
        'type' => 'default',
        'configuration' => json_encode([]),
        'provider' => 'up_cloud',
        'status' => ServerStatus::Running->value,
        'status_updated_at' => now(),
        'reboot_requested_at' => null,
        'meta' => json_encode([]),
        'exception_class' => null,
        'exception_message' => null,
        'exception_trace' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $server = Server::query()->firstOrFail();

    app(DynamicServerActionLogger::class)->log(
        action: 'refresh_server',
        server: $server,
        status: 'success',
        message: 'Refreshed.',
        payload: ['status' => 'running'],
    );

    $log = DynamicServerActionLog::query()->first();

    expect($log)
        ->not()
        ->toBeNull()
        ->and($log->action)
        ->toBe('refresh_server')
        ->and($log->server_name)
        ->toBe($server->name)
        ->and($log->payload['status'])
        ->toBe('running');
});
