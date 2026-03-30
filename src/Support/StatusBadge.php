<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Support;

use Spatie\DynamicServers\Enums\ServerStatus;

class StatusBadge
{
    public static function normalizeEnum(
        string | ServerStatus | null $status,
    ): ?ServerStatus {
        if ($status instanceof ServerStatus) {
            return $status;
        }

        return is_string($status)
            ? ServerStatus::tryFrom(strtolower($status))
            : null;
    }

    public static function value(string | ServerStatus | null $status): ?string
    {
        $normalizedStatus = static::normalizeEnum($status);

        if ($normalizedStatus instanceof ServerStatus) {
            return $normalizedStatus->value;
        }

        return is_string($status) ? strtolower($status) : null;
    }

    public static function color(string | ServerStatus | null $status): string
    {
        return match (static::value($status)) {
            'running' => 'success',
            'starting', 'rebooting' => 'info',
            'stopping', 'deleting' => 'warning',
            'stopped', 'deleted', 'paused' => 'gray',
            'errored', 'hanging' => 'danger',
            default => 'gray',
        };
    }

    public static function icon(string | ServerStatus | null $status): string
    {
        return match (static::value($status)) {
            'running' => 'heroicon-m-check-circle',
            'starting' => 'heroicon-m-arrow-path',
            'rebooting' => 'heroicon-m-arrow-path-rounded-square',
            'stopping', 'deleting' => 'heroicon-m-stop-circle',
            'stopped', 'deleted' => 'heroicon-m-power',
            'errored' => 'heroicon-m-x-circle',
            'hanging' => 'heroicon-m-exclamation-triangle',
            default => 'heroicon-m-question-mark-circle',
        };
    }

    public static function label(string | ServerStatus | null $status): string
    {
        $normalized = static::value($status);

        return $normalized === null
            ? 'Unknown'
            : str($normalized)->replace('_', ' ')->headline()->toString();
    }
}
