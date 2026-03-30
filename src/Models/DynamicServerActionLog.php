<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $action
 * @property string|null $server_name
 * @property string|null $actor_type
 * @property int|string|null $actor_id
 * @property string $status
 * @property string|null $message
 * @property array<string, mixed>|null $payload
 * @property Carbon|null $created_at
 */
class DynamicServerActionLog extends Model
{
    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
    ];
}
