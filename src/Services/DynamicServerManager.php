<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Services;

use Arseno25\DynamicServers\Models\DynamicServerPolicy;
use Arseno25\DynamicServers\Support\Permissions;
use Arseno25\DynamicServers\Support\StatusBadge;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use RuntimeException;
use Spatie\DynamicServers\Enums\ServerStatus;
use Spatie\DynamicServers\Facades\DynamicServers as EngineDynamicServers;
use Spatie\DynamicServers\Models\Server;
use Throwable;

class DynamicServerManager
{
    public function __construct(
        protected DynamicServerPolicyResolver $policyResolver,
        protected DynamicServerActionLogger $logger,
        protected QueuePressureResolver $queuePressureResolver,
    ) {}

    public function provisionedCount(?string $type = null): int
    {
        return Server::query()
            ->when(
                $type,
                fn ($query, string $type) => $query->where('type', $type),
            )
            ->provisioned()
            ->count();
    }

    public function statusSummary(): array
    {
        $counts = Server::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $summary = [];

        foreach (ServerStatus::cases() as $status) {
            $summary[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        $summary['total'] = (int) array_sum($summary);
        $summary['hanging_detected'] = $this->hangingServers()->count();

        return $summary;
    }

    public function hangingServers(int $limit = 10): Collection
    {
        return $this->hangingServersQuery($limit)->get();
    }

    public function hangingServersQuery(int $limit = 10): Builder
    {
        $threshold = now()->subMinutes(
            (int) config(
                'dynamic-servers.mark_server_as_hanging_after_minutes',
                10,
            ),
        );

        return Server::query()
            ->where(function ($query) use ($threshold): void {
                $query
                    ->where('status', ServerStatus::Hanging)
                    ->orWhere(function ($query) use ($threshold): void {
                        $query
                            ->whereIn('status', [
                                ServerStatus::New,
                                ServerStatus::Starting,
                                ServerStatus::Stopping,
                                ServerStatus::Rebooting,
                                ServerStatus::Deleting,
                            ])
                            ->where('status_updated_at', '<=', $threshold);
                    });
            })
            ->latest('status_updated_at')
            ->limit($limit);
    }

    public function queuePressure(?DynamicServerPolicy $policy = null): array
    {
        return $this->queuePressureResolver->resolve($policy);
    }

    public function activePolicy(): DynamicServerPolicy
    {
        return $this->policyResolver->active();
    }

    public function syncDesiredCountWithPolicy(
        ?DynamicServerPolicy $policy = null,
    ): DynamicServerPolicy {
        $policy ??= $this->activePolicy();

        $desiredCount = $this->queuePressure($policy)[
            'suggested_desired_count'
        ];

        return $this->policyResolver->updateDesiredCount(
            $desiredCount,
            $policy,
        );
    }

    public function ensureDesiredCount(
        ?DynamicServerPolicy $policy = null,
        ?string $type = null,
    ): DynamicServerPolicy {
        $policy ??= $this->activePolicy();
        $type ??= 'default';

        $this->assertScalingProviderConfigured($type);

        $policy = $this->policyResolver->updateDesiredCount(
            $policy->desired_servers,
            $policy,
        );

        EngineDynamicServers::ensure($policy->desired_servers, $type);

        $this->logger->log(
            action: 'ensure_desired_count',
            status: 'success',
            message: "Ensured {$policy->desired_servers} server(s) for [{$type}].",
            payload: [
                'desired_servers' => $policy->desired_servers,
                'type' => $type,
            ],
        );

        return $policy;
    }

    public function increaseDesiredCount(
        int $by = 1,
        ?DynamicServerPolicy $policy = null,
        ?string $type = null,
    ): DynamicServerPolicy {
        $policy ??= $this->activePolicy();
        $type ??= 'default';
        $policy = $this->policyResolver->updateDesiredCount(
            $policy->desired_servers + $by,
            $policy,
        );

        return $this->ensureDesiredCount($policy, $type);
    }

    public function decreaseDesiredCount(
        int $by = 1,
        ?DynamicServerPolicy $policy = null,
        ?string $type = null,
    ): DynamicServerPolicy {
        $policy ??= $this->activePolicy();
        $type ??= 'default';
        $policy = $this->policyResolver->updateDesiredCount(
            $policy->desired_servers - $by,
            $policy,
        );

        return $this->ensureDesiredCount($policy, $type);
    }

    public function refreshServerState(Server $server): Server
    {
        $server->refresh();

        if (
            $server->isProbablyHanging() &&
            StatusBadge::normalizeEnum($server->status) !==
                ServerStatus::Hanging
        ) {
            $server->markAsHanging();
        }

        $this->logger->log(
            action: 'refresh_server',
            server: $server,
            status: 'success',
            message: "Refreshed state for server [{$server->name}].",
            payload: ['status' => StatusBadge::value($server->status)],
        );

        return $server->refresh();
    }

    public function rebootServer(Server $server): void
    {
        $server->reboot();

        $this->logger->log(
            action: 'reboot_server',
            server: $server,
            status: 'success',
            message: "Requested reboot for server [{$server->name}].",
        );
    }

    public function stopServer(Server $server): void
    {
        $server->stop();

        $this->logger->log(
            action: 'stop_server',
            server: $server,
            status: 'success',
            message: "Requested stop for server [{$server->name}].",
        );
    }

    public function canDeleteRecord(Server $server): bool
    {
        if (! Permissions::allowsDangerousActions()) {
            return false;
        }

        return in_array(
            StatusBadge::normalizeEnum($server->status),
            [
                ServerStatus::Deleted,
                ServerStatus::Stopped,
                ServerStatus::Errored,
                ServerStatus::Hanging,
            ],
            true,
        );
    }

    public function deleteServerRecord(Server $server): void
    {
        if (! $this->canDeleteRecord($server)) {
            throw new RuntimeException(
                'Deleting this server record is not allowed.',
            );
        }

        $name = $server->name;
        $server->delete();

        $this->logger->log(
            action: 'delete_server_record',
            status: 'success',
            message: "Deleted local record for server [{$name}].",
            payload: ['server_name' => $name],
        );
    }

    public function resyncFleet(): int
    {
        $count = 0;

        Server::query()
            ->latest('status_updated_at')
            ->get()
            ->each(function (Server $server) use (&$count): void {
                $this->refreshServerState($server);
                $count++;
            });

        $this->logger->log(
            action: 'maintenance_resync',
            status: 'success',
            message: "Resynced {$count} server record(s).",
            payload: ['count' => $count],
        );

        return $count;
    }

    public function openProviderUrl(Server $server): ?string
    {
        return $server->meta('provider_url') ??
            ($server->meta('console_url') ?? $server->meta('url'));
    }

    public function canRunScalingActions(?string $type = null): bool
    {
        return $this->scalingConfigurationErrorMessage($type) === null;
    }

    public function scalingConfigurationErrorMessage(
        ?string $type = null,
    ): ?string {
        $type ??= 'default';
        $providerName = EngineDynamicServers::getServerType($type)
            ->providerName;
        $providerConfig = config("dynamic-servers.providers.{$providerName}");

        if (! is_array($providerConfig)) {
            return "Dynamic server provider [{$providerName}] is not configured.";
        }

        $requiredOptions = $providerConfig['required_options'] ?? [];

        if ($requiredOptions === [] && $providerName === 'up_cloud') {
            $requiredOptions = [
                'username' => 'UP_CLOUD_USER_NAME',
                'password' => 'UP_CLOUD_PASSWORD',
                'disk_image' => 'UP_CLOUD_DISK_IMAGE_UUID',
            ];
        }

        if ($requiredOptions === []) {
            return null;
        }

        $missingOptions = collect($requiredOptions)
            ->mapWithKeys(function (mixed $label, mixed $key): array {
                if (is_int($key)) {
                    return [$label => $label];
                }

                return [$key => $label];
            })
            ->filter(function (mixed $label, string $key) use (
                $providerConfig,
            ): bool {
                return blank(data_get($providerConfig, "options.{$key}"));
            })
            ->values()
            ->all();

        if ($missingOptions === []) {
            return null;
        }

        $missingList = implode(', ', $missingOptions);

        return "Dynamic server provider [{$providerName}] is not configured. Set {$missingList} before running scaling actions.";
    }

    public function safeCall(
        callable $callback,
        string $action,
        ?Server $server = null,
        array $payload = [],
    ): mixed {
        try {
            return $callback($this);
        } catch (Throwable $exception) {
            $this->logger->log(
                action: $action,
                server: $server,
                status: 'failed',
                message: $exception->getMessage(),
                payload: [...$payload, 'exception' => $exception::class],
            );

            throw $exception;
        }
    }

    protected function assertScalingProviderConfigured(string $type): void
    {
        $message = $this->scalingConfigurationErrorMessage($type);

        if ($message !== null) {
            throw new RuntimeException($message);
        }
    }
}
