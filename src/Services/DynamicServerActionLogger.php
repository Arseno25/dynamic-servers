<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Services;

use Arseno25\DynamicServers\Models\DynamicServerActionLog;
use Arseno25\DynamicServers\Models\DynamicServerSetting;
use Illuminate\Contracts\Auth\Authenticatable;
use Spatie\DynamicServers\Models\Server;

class DynamicServerActionLogger
{
    public function enabled(): bool
    {
        return (bool) DynamicServerSetting::getValue(
            'logging.enabled',
            config('dynamic-servers.logging.enabled', true),
        );
    }

    public function log(
        string $action,
        ?Server $server = null,
        string $status = 'success',
        ?string $message = null,
        array $payload = [],
        ?Authenticatable $actor = null,
    ): ?DynamicServerActionLog {
        if (! $this->enabled()) {
            return null;
        }

        $actor ??= auth()->user();

        return DynamicServerActionLog::query()->create([
            'action' => $action,
            'server_name' => $server?->name,
            'actor_type' => $actor ? $actor::class : 'system',
            'actor_id' => $actor?->getAuthIdentifier(),
            'status' => $status,
            'message' => $message,
            'payload' => config('dynamic-servers.logging.keep_payloads', true)
                ? $payload
                : null,
        ]);
    }
}
