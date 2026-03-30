<?php

declare(strict_types=1);

use Arseno25\DynamicServers\Models\DynamicServerSetting;
use Arseno25\DynamicServers\Pages\DynamicServersSettings;
use Arseno25\DynamicServers\Pages\ScalingControl;
use Arseno25\DynamicServers\Resources\Servers\ServerResource;
use Arseno25\DynamicServers\Support\Permissions;

it('guards view and control surfaces by ability', function (): void {
    $this->actingAsAbilities([Permissions::ability(Permissions::VIEW)]);

    expect(ServerResource::canViewAny())->toBeTrue()
        ->and(ScalingControl::canAccess())->toBeFalse()
        ->and(DynamicServersSettings::canAccess())->toBeFalse();
});

it('requires explicit dangerous permission and safety toggle', function (): void {
    DynamicServerSetting::instance()->merge([
        'safety' => ['allow_dangerous_actions' => true],
    ]);

    $this->actingAsAbilities([Permissions::ability(Permissions::CONTROL)]);

    expect(Permissions::allowsDangerousActions())->toBeFalse();

    $this->actingAsAbilities([
        Permissions::ability(Permissions::CONTROL),
        Permissions::ability(Permissions::DANGEROUS),
    ]);

    expect(Permissions::allowsDangerousActions())->toBeTrue();
});
