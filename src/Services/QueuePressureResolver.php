<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Services;

use Arseno25\DynamicServers\Models\DynamicServerPolicy;
use Arseno25\DynamicServers\Models\DynamicServerSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Horizon\WaitTimeCalculator;

class QueuePressureResolver
{
    public function resolve(?DynamicServerPolicy $policy = null): array
    {
        $policy ??= app(DynamicServerPolicyResolver::class)->active();

        $mode = (string) DynamicServerSetting::getValue(
            'defaults.queue_metric_mode',
            $policy->queue_metric_mode ?: config('dynamic-servers.defaults.queue_metric_mode', 'database_jobs')
        );

        $queueName = $policy->queue_name ?: config('dynamic-servers.defaults.queue_name', 'default');

        $value = match ($mode) {
            'horizon_wait_time' => $this->resolveHorizonWaitTime($queueName),
            'database_jobs' => $this->resolvePendingJobs($queueName),
            default => 0,
        };

        $suggestedDesiredCount = app(DynamicServerPolicyResolver::class)->resolveDesiredCount($value, $policy);

        return [
            'mode' => $mode,
            'label' => match ($mode) {
                'horizon_wait_time' => 'Horizon wait time (minutes)',
                'database_jobs' => 'Pending jobs',
                default => 'Queue pressure',
            },
            'queue_name' => $queueName,
            'value' => $value,
            'suggested_desired_count' => $suggestedDesiredCount,
        ];
    }

    protected function resolvePendingJobs(string $queueName): int
    {
        if (! Schema::hasTable('jobs')) {
            return 0;
        }

        return (int) DB::table('jobs')
            ->when($queueName !== '', fn ($query) => $query->where('queue', $queueName))
            ->count();
    }

    protected function resolveHorizonWaitTime(string $queueName): int
    {
        if (! class_exists(WaitTimeCalculator::class)) {
            return 0;
        }

        return (int) ceil(app(WaitTimeCalculator::class)->calculate($queueName));
    }
}
