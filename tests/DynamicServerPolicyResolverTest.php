<?php

declare(strict_types=1);

use Arseno25\DynamicServers\Services\DynamicServerPolicyResolver;

it('creates an active policy from defaults when none exists', function (): void {
    $policy = app(DynamicServerPolicyResolver::class)->active();

    expect($policy->exists)->toBeTrue()
        ->and($policy->desired_servers)->toBe(config('dynamic-servers.defaults.desired_servers'))
        ->and($policy->is_active)->toBeTrue();
});

it('clamps desired count to min and max boundaries', function (): void {
    $resolver = app(DynamicServerPolicyResolver::class);
    $policy = $resolver->active();
    $policy->min_servers = 2;
    $policy->max_servers = 5;
    $policy->save();

    expect($resolver->resolveDesiredCount(1, $policy))->toBe(2)
        ->and($resolver->resolveDesiredCount(70, $policy))->toBe(5);
});
