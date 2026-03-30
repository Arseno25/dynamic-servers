<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * @property array<string, mixed> $settings
 */
class DynamicServerSetting extends Model
{
    protected $guarded = [];

    protected $casts = [
        'settings' => 'array',
    ];

    public static function instance(): self
    {
        $model = new self;

        if (! Schema::hasTable($model->getTable())) {
            return new self(['settings' => []]);
        }

        /** @var self $instance */
        $instance = self::query()->firstOrCreate([], ['settings' => []]);

        return $instance;
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $settings = static::instance()->settings ?? [];

        return data_get($settings, $key, $default);
    }

    public function merge(array $settings): self
    {
        $this->settings = array_replace_recursive(
            $this->settings ?? [],
            $settings,
        );

        if ($this->exists || Schema::hasTable($this->getTable())) {
            $this->save();
        }

        return $this;
    }
}
