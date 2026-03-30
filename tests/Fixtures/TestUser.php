<?php

declare(strict_types=1);

namespace Arseno25\DynamicServers\Tests\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;

class TestUser extends Authenticatable
{
    public array $abilities = [];

    public function can($ability, $arguments = []): bool
    {
        return in_array($ability, $this->abilities, true);
    }
}
