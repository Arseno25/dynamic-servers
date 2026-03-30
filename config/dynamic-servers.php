<?php

declare(strict_types=1);

use Spatie\DynamicServers\Actions\FindServersToStopAction;
use Spatie\DynamicServers\Actions\GenerateServerNameAction;
use Spatie\DynamicServers\Actions\RebootServerAction;
use Spatie\DynamicServers\Actions\StartServerAction;
use Spatie\DynamicServers\Actions\StopServerAction;
use Spatie\DynamicServers\Jobs\CreateServerJob;
use Spatie\DynamicServers\Jobs\DeleteServerJob;
use Spatie\DynamicServers\Jobs\RebootServerJob;
use Spatie\DynamicServers\Jobs\StopServerJob;
use Spatie\DynamicServers\Jobs\VerifyServerDeletedJob;
use Spatie\DynamicServers\Jobs\VerifyServerRebootedJob;
use Spatie\DynamicServers\Jobs\VerifyServerStartedJob;
use Spatie\DynamicServers\Jobs\VerifyServerStoppedJob;
use Spatie\DynamicServers\ServerProviders\UpCloud\UpCloudServerProvider;

return [
    'providers' => [
        'up_cloud' => [
            'class' => UpCloudServerProvider::class,
            'maximum_servers_in_account' => (int) env(
                'DYNAMIC_SERVERS_UP_CLOUD_MAXIMUM_SERVERS',
                20,
            ),
            'required_options' => [
                'username' => 'UP_CLOUD_USER_NAME',
                'password' => 'UP_CLOUD_PASSWORD',
                'disk_image' => 'UP_CLOUD_DISK_IMAGE_UUID',
            ],
            'options' => [
                'username' => env('UP_CLOUD_USER_NAME'),
                'password' => env('UP_CLOUD_PASSWORD'),
                'disk_image' => env('UP_CLOUD_DISK_IMAGE_UUID'),
            ],
        ],
    ],
    'actions' => [
        'generate_server_name' => GenerateServerNameAction::class,
        'start_server' => StartServerAction::class,
        'stop_server' => StopServerAction::class,
        'find_servers_to_stop' => FindServersToStopAction::class,
        'reboot_server' => RebootServerAction::class,
    ],
    'jobs' => [
        'create_server' => CreateServerJob::class,
        'verify_server_started' => VerifyServerStartedJob::class,
        'stop_server' => StopServerJob::class,
        'verify_server_stopped' => VerifyServerStoppedJob::class,
        'delete_server' => DeleteServerJob::class,
        'verify_server_deleted' => VerifyServerDeletedJob::class,
        'reboot_server' => RebootServerJob::class,
        'verify_server_rebooted' => VerifyServerRebootedJob::class,
    ],
    'mark_server_as_hanging_after_minutes' => (int) env(
        'DYNAMIC_SERVERS_MARK_HANGING_AFTER_MINUTES',
        10,
    ),
    'prune_stopped_servers_from_local_db_after_days' => (int) env(
        'DYNAMIC_SERVERS_PRUNE_STOPPED_AFTER_DAYS',
        7,
    ),
    'throw_exception_when_hitting_maximum_server_limit' => (bool) env(
        'DYNAMIC_SERVERS_THROW_ON_LIMIT',
        false,
    ),
    'navigation' => [
        'group' => env('DYNAMIC_SERVERS_NAVIGATION_GROUP', 'Infrastructure'),
        'icon' => 'heroicon-o-server-stack',
        'sort' => [
            'servers' => 40,
            'scaling' => 41,
            'settings' => 49,
        ],
    ],
    'features' => [
        'widgets' => [
            'stats_overview' => true,
            'queue_pressure' => true,
            'recent_actions' => true,
            'hanging_servers' => true,
        ],
        'manual_scaling' => true,
        'dangerous_actions' => false,
    ],
    'polling' => [
        'server_resource' => '15s',
        'widgets' => '20s',
        'scaling_control' => '15s',
    ],
    'permissions' => [
        'view' => 'view_dynamic_servers',
        'control' => 'control_dynamic_servers',
        'manage_settings' => 'manage_dynamic_server_settings',
        'view_logs' => 'view_dynamic_server_logs',
        'dangerous' => 'dangerous_dynamic_server_actions',
    ],
    'actions_ui' => [
        'allow_manual_scaling' => true,
        'allow_force_stop' => false,
        'allow_force_delete' => false,
    ],
    'ui' => [
        'show_provider_payload_details' => true,
        'empty_state_heading' => 'No dynamic servers found',
        'empty_state_description' => 'Dynamic server records will appear here once the Spatie engine provisions infrastructure.',
    ],
    'logging' => [
        'enabled' => true,
        'keep_payloads' => true,
        'recent_limit' => 25,
    ],
    'safety' => [
        'require_confirmation' => true,
        'cooldown_seconds' => 60,
        'allow_dangerous_actions' => false,
    ],
    'defaults' => [
        'policy_name' => 'Default policy',
        'policy_mode' => 'automatic',
        'queue_metric_mode' => 'database_jobs',
        'queue_name' => 'default',
        'min_servers' => 0,
        'max_servers' => 10,
        'desired_servers' => 0,
        'wait_time_per_server' => 10,
        'cooldown_seconds' => 60,
    ],
];
