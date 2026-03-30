<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $name
 * @property string $mode
 * @property string $queue_metric_mode
 * @property string|null $queue_name
 * @property int $min_servers
 * @property int $max_servers
 * @property int $desired_servers
 * @property int $wait_time_per_server
 * @property int $cooldown_seconds
 * @property bool $is_active
 * @property Carbon|null $last_scaled_at
 */
class DynamicServerPolicy extends Model
{
    protected $guarded = [];

    protected $casts = [
        'min_servers' => 'integer',
        'max_servers' => 'integer',
        'desired_servers' => 'integer',
        'wait_time_per_server' => 'integer',
        'cooldown_seconds' => 'integer',
        'is_active' => 'boolean',
        'last_scaled_at' => 'datetime',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
