<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Services;

use Arseno25\DynamicServers\Models\DynamicServerPolicy;
use Illuminate\Support\Facades\Schema;

class DynamicServerPolicyResolver
{
    public function active(): DynamicServerPolicy
    {
        if (! Schema::hasTable((new DynamicServerPolicy)->getTable())) {
            return new DynamicServerPolicy($this->defaults());
        }

        return DynamicServerPolicy::query()->active()->first()
            ?? DynamicServerPolicy::query()->create($this->defaults());
    }

    public function defaults(): array
    {
        return [
            'name' => config('dynamic-servers.defaults.policy_name', 'Default policy'),
            'mode' => config('dynamic-servers.defaults.policy_mode', 'automatic'),
            'queue_metric_mode' => config('dynamic-servers.defaults.queue_metric_mode', 'database_jobs'),
            'queue_name' => config('dynamic-servers.defaults.queue_name', 'default'),
            'min_servers' => (int) config('dynamic-servers.defaults.min_servers', 0),
            'max_servers' => (int) config('dynamic-servers.defaults.max_servers', 10),
            'desired_servers' => (int) config('dynamic-servers.defaults.desired_servers', 0),
            'wait_time_per_server' => (int) config('dynamic-servers.defaults.wait_time_per_server', 10),
            'cooldown_seconds' => (int) config('dynamic-servers.defaults.cooldown_seconds', 60),
            'is_active' => true,
        ];
    }

    public function clampDesiredCount(int $desiredCount, ?DynamicServerPolicy $policy = null): int
    {
        $policy ??= $this->active();

        return max($policy->min_servers, min($policy->max_servers, $desiredCount));
    }

    public function resolveDesiredCount(float | int $pressure, ?DynamicServerPolicy $policy = null): int
    {
        $policy ??= $this->active();
        $waitTimePerServer = max(1, $policy->wait_time_per_server);
        $desiredCount = (int) ceil($pressure / $waitTimePerServer);

        return $this->clampDesiredCount($desiredCount, $policy);
    }

    public function updateDesiredCount(int $desiredCount, ?DynamicServerPolicy $policy = null): DynamicServerPolicy
    {
        $policy ??= $this->active();
        $policy->desired_servers = $this->clampDesiredCount($desiredCount, $policy);
        $policy->last_scaled_at = now();

        if ($policy->exists) {
            $policy->save();
        }

        return $policy;
    }
}
