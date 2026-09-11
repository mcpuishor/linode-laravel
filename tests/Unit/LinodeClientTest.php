<?php

use Mcpuishor\LinodeLaravel\Database;
use Mcpuishor\LinodeLaravel\Firewalls;
use Mcpuishor\LinodeLaravel\Instances;
use Mcpuishor\LinodeLaravel\LinodeClient;
use Mcpuishor\LinodeLaravel\NodeBalancers;
use Mcpuishor\LinodeLaravel\Regions;

beforeEach(function () {
    config(config_for_testing());
});

describe('Resolving resources', function () {
    it('resolves them from an instance', function () {
        $client = app(LinodeClient::class);

        expect($client->instances())->toBeInstanceOf(Instances::class)
            ->and($client->databases())->toBeInstanceOf(Database::class)
            ->and($client->regions())->toBeInstanceOf(Regions::class)
            ->and($client->nodeBalancers())->toBeInstanceOf(NodeBalancers::class)
            ->and($client->firewalls())->toBeInstanceOf(Firewalls::class);
    });

    it('resolves them statically', function () {
        expect(LinodeClient::instances())->toBeInstanceOf(Instances::class)
            ->and(LinodeClient::databases())->toBeInstanceOf(Database::class)
            ->and(LinodeClient::regions())->toBeInstanceOf(Regions::class)
            ->and(LinodeClient::nodeBalancers())->toBeInstanceOf(NodeBalancers::class)
            ->and(LinodeClient::firewalls())->toBeInstanceOf(Firewalls::class);
    });
});

describe('Unknown methods', function () {
    it('throws instead of recursing forever', function () {
        // __call used to re-dispatch to itself for anything undefined, so this
        // died with a stack overflow rather than a usable error.
        expect(fn () => app(LinodeClient::class)->nope())
            ->toThrow(BadMethodCallException::class, 'Call to undefined method');
    });

    it('throws for unknown static calls too', function () {
        expect(fn () => LinodeClient::alsoNope())
            ->toThrow(BadMethodCallException::class, 'Call to undefined method');
    });
});
