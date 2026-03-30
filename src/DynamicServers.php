<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers;

use Arseno25\DynamicServers\Models\DynamicServerSetting;
use Arseno25\DynamicServers\Services\DynamicServerActionLogger;
use Arseno25\DynamicServers\Services\DynamicServerManager;
use Arseno25\DynamicServers\Services\DynamicServerPolicyResolver;
use Arseno25\DynamicServers\Services\QueuePressureResolver;

class DynamicServers
{
    public function __construct(
        protected DynamicServerManager $manager,
        protected DynamicServerPolicyResolver $policyResolver,
        protected DynamicServerActionLogger $actionLogger,
        protected QueuePressureResolver $queuePressureResolver,
    ) {}

    public function manager(): DynamicServerManager
    {
        return $this->manager;
    }

    public function policies(): DynamicServerPolicyResolver
    {
        return $this->policyResolver;
    }

    public function logger(): DynamicServerActionLogger
    {
        return $this->actionLogger;
    }

    public function queuePressure(): QueuePressureResolver
    {
        return $this->queuePressureResolver;
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return DynamicServerSetting::getValue(
            $key,
            config("dynamic-servers.{$key}", $default),
        );
    }

    public function settings(): DynamicServerSetting
    {
        return DynamicServerSetting::instance();
    }
}
