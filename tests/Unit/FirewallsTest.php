<?php

use Illuminate\Support\Facades\Http;
use Mcpuishor\LinodeLaravel\Exceptions\ResourceNotFoundException;
use Mcpuishor\LinodeLaravel\Firewall;
use Mcpuishor\LinodeLaravel\FirewallDevice;
use Mcpuishor\LinodeLaravel\FirewallDevices;
use Mcpuishor\LinodeLaravel\Firewalls;
use Mcpuishor\LinodeLaravel\LinodeClient;

beforeEach(function () {
    config(config_for_testing());
});

function firewalls(): Firewalls
{
    return app(LinodeClient::class)->firewalls();
}

function devices(): FirewallDevices
{
    return firewalls()->find(5)->devices();
}

const FIREWALL_URL = 'https://api.linode.com/v4/networking/firewalls/5';
const DEVICES_URL = FIREWALL_URL . '/devices';

function firewallPage(array $records): array
{
    return ['data' => $records, 'page' => 1, 'pages' => 1, 'results' => count($records)];
}

function device(int $deviceId, int $entityId, string $type = 'linode'): array
{
    return ['id' => $deviceId, 'entity' => ['id' => $entityId, 'type' => $type, 'label' => 'x', 'url' => '/']];
}

describe('Firewalls', function () {
    it('lists, gets, creates, updates and deletes', function () {
        Http::fake([
            '*/networking/firewalls?*' => Http::response(firewallPage([['id' => 5]]), 200),
            '*/networking/firewalls/5' => Http::sequence()
                ->push(['id' => 5, 'status' => 'enabled'], 200)
                ->push(['id' => 5, 'label' => 'renamed'], 200)
                ->push([], 200),
            '*/networking/firewalls' => Http::response(['id' => 6], 200),
        ]);

        expect(firewalls()->all()->all())->toHaveCount(1)
            ->and(firewalls()->get(5)->status)->toBe('enabled')
            ->and(firewalls()->create(['label' => 'fleet', 'rules' => []])->id)->toBe(6)
            ->and(firewalls()->update(5, ['label' => 'renamed'])->label)->toBe('renamed')
            ->and(firewalls()->delete(5))->toBeTrue();

        Http::assertSent(fn ($r) => $r->method() === 'DELETE' && $r->url() === FIREWALL_URL);
    });

    it('throws when a firewall comes back empty', function () {
        Http::fake(['*/networking/firewalls/5' => Http::response([], 200)]);

        expect(fn () => firewalls()->get(5))
            ->toThrow(ResourceNotFoundException::class, 'Firewall [5] was not found');
    });
});

describe('One firewall', function () {
    it('binds without calling the api', function () {
        Http::fake();

        expect(firewalls()->find(5))->toBeInstanceOf(Firewall::class)
            ->and(firewalls()->find(5)->id)->toBe(5);

        Http::assertNothingSent();
    });

    it('enables and disables through status', function () {
        Http::fake([FIREWALL_URL => Http::response(['id' => 5], 200)]);

        firewalls()->find(5)->disable();
        firewalls()->find(5)->enable();

        $statuses = [];
        Http::assertSent(function ($r) use (&$statuses) {
            $statuses[] = $r['status'];

            return $r->method() === 'PUT';
        });

        expect($statuses)->toBe(['disabled', 'enabled']);
    });

    it('reads and replaces rules', function () {
        Http::fake([FIREWALL_URL . '/rules' => Http::sequence()
            ->push(['inbound_policy' => 'DROP', 'inbound' => []], 200)
            ->push(['inbound_policy' => 'ACCEPT', 'inbound' => []], 200),
        ]);

        $firewall = firewalls()->find(5);

        expect($firewall->rules()->inbound_policy)->toBe('DROP')
            ->and($firewall->updateRules(['inbound_policy' => 'ACCEPT'])->inbound_policy)->toBe('ACCEPT');

        Http::assertSent(fn ($r) => $r->method() === 'PUT' && $r['inbound_policy'] === 'ACCEPT');
    });
});

describe('Devices', function () {
    it('binds without calling the api', function () {
        Http::fake();

        $device = devices()->find(70);

        expect($device)->toBeInstanceOf(FirewallDevice::class)
            ->and($device->firewallId)->toBe(5)
            ->and($device->id)->toBe(70);

        Http::assertNothingSent();
    });

    it('attaches a linode by default', function () {
        Http::fake([DEVICES_URL => Http::response(device(70, 123), 200)]);

        expect(devices()->create(123)->id)->toBe(70);

        Http::assertSent(fn ($r) => $r->method() === 'POST'
            && $r->url() === DEVICES_URL
            && $r['id'] === 123
            && $r['type'] === 'linode');
    });

    it('attaches a nodebalancer when asked', function () {
        Http::fake([DEVICES_URL => Http::response(device(71, 10, 'nodebalancer'), 200)]);

        devices()->create(10, FirewallDevices::TYPE_NODEBALANCER);

        Http::assertSent(fn ($r) => $r['id'] === 10 && $r['type'] === 'nodebalancer');
    });

    it('lists, gets and deletes', function () {
        Http::fake([
            DEVICES_URL . '?*' => Http::response(firewallPage([device(70, 123)]), 200),
            DEVICES_URL . '/70' => Http::sequence()
                ->push(device(70, 123), 200)
                ->push([], 200),
        ]);

        expect(devices()->all()->all())->toHaveCount(1)
            ->and(devices()->get(70)->entity->id)->toBe(123)
            ->and(devices()->find(70)->delete())->toBeTrue();
    });
});

describe('Finding a device by entity', function () {
    it('matches on entity id and type, across pages', function () {
        Http::fake([
            DEVICES_URL . '?page=1*' => Http::response(['data' => [device(70, 123, 'nodebalancer')], 'page' => 1, 'pages' => 2], 200),
            DEVICES_URL . '?page=2*' => Http::response(['data' => [device(71, 123)], 'page' => 2, 'pages' => 2], 200),
        ]);

        // Same entity id, different type on page 1 — must not match.
        expect(devices()->findByEntity(123)->id)->toBe(71);
        Http::assertSentCount(2);
    });

    it('returns null when the firewall does not cover the entity', function () {
        Http::fake([DEVICES_URL . '?*' => Http::response(firewallPage([device(70, 123)]), 200)]);

        expect(devices()->findByEntity(999))->toBeNull();
    });

    it('does not attach an entity twice', function () {
        Http::fake([
            DEVICES_URL . '?*' => Http::response(firewallPage([device(70, 123)]), 200),
            DEVICES_URL => Http::response(device(99, 123), 200),
        ]);

        expect(devices()->createUnlessEntity(123)->id)->toBe(70);
        Http::assertNotSent(fn ($r) => $r->method() === 'POST');
    });

    it('attaches when the entity is not yet covered', function () {
        Http::fake([
            DEVICES_URL . '?*' => Http::response(firewallPage([]), 200),
            DEVICES_URL => Http::response(device(99, 123), 200),
        ]);

        expect(devices()->createUnlessEntity(123)->id)->toBe(99);
        Http::assertSent(fn ($r) => $r->method() === 'POST' && $r['id'] === 123);
    });

    it('deletes by entity and reports whether there was anything to delete', function () {
        Http::fake([
            DEVICES_URL . '?*' => Http::sequence()
                ->push(firewallPage([device(70, 123)]), 200)
                ->push(firewallPage([]), 200),
            DEVICES_URL . '/70' => Http::response([], 200),
        ]);

        expect(devices()->deleteByEntity(123))->toBeTrue()
            ->and(devices()->deleteByEntity(123))->toBeFalse();

        Http::assertSent(fn ($r) => $r->method() === 'DELETE' && $r->url() === DEVICES_URL . '/70');
        Http::assertSentCount(3);
    });
});
