<?php

use Illuminate\Support\Facades\Http;
use Mcpuishor\LinodeLaravel\ConfigProfile;
use Mcpuishor\LinodeLaravel\Disk;
use Mcpuishor\LinodeLaravel\Instance;
use Mcpuishor\LinodeLaravel\LinodeClient;
use Mcpuishor\LinodeLaravel\ValueObject;

beforeEach(function () {
    config(config_for_testing());
});

function instance(int $id = 123): Instance
{
    return app(LinodeClient::class)->instances()->find($id);
}

describe('Binding to an instance', function () {
    it('returns a handle without calling the api', function () {
        Http::fake();

        expect(instance())->toBeInstanceOf(Instance::class)
            ->and(instance()->id)->toBe(123);

        Http::assertNothingSent();
    });
});

describe('Power operations', function () {
    it('boots', function () {
        Http::fake(['*/linode/instances/123/boot' => Http::response([], 200)]);

        expect(instance()->boot())->toBeTrue();
        Http::assertSent(fn ($r) => $r->method() === 'POST'
            && $r->url() === 'https://api.linode.com/v4/linode/instances/123/boot');
    });

    it('boots into a specific config profile', function () {
        Http::fake(['*/linode/instances/123/boot' => Http::response([], 200)]);

        instance()->boot(456);

        Http::assertSent(fn ($r) => $r['config_id'] === 456);
    });

    it('reboots and shuts down', function () {
        Http::fake([
            '*/linode/instances/123/reboot' => Http::response([], 200),
            '*/linode/instances/123/shutdown' => Http::response([], 200),
        ]);

        expect(instance()->reboot())->toBeTrue()
            ->and(instance()->shutdown())->toBeTrue();

        Http::assertSentCount(2);
    });
});

describe('Lifecycle operations', function () {
    it('resizes with the target type', function () {
        Http::fake(['*/linode/instances/123/resize' => Http::response([], 200)]);

        expect(instance()->resize('g6-standard-2', ['migration_type' => 'warm']))->toBeTrue();

        Http::assertSent(fn ($r) => $r['type'] === 'g6-standard-2' && $r['migration_type'] === 'warm');
    });

    it('rebuilds with image and root password', function () {
        Http::fake(['*/linode/instances/123/rebuild' => Http::response(['id' => 123], 200)]);

        $result = instance()->rebuild('linode/ubuntu24.04', 's3cret-pass', ['booted' => false]);

        expect($result)->toBeInstanceOf(ValueObject::class);
        Http::assertSent(fn ($r) => $r['image'] === 'linode/ubuntu24.04'
            && $r['root_pass'] === 's3cret-pass'
            && $r['booted'] === false);
    });

    it('resets the root password using root_pass', function () {
        Http::fake(['*/linode/instances/123/password' => Http::response([], 200)]);

        expect(instance()->resetPassword('n3w-password'))->toBeTrue();
        Http::assertSent(fn ($r) => $r['root_pass'] === 'n3w-password');
    });

    it('clones, migrates and mutates', function () {
        Http::fake([
            '*/linode/instances/123/clone' => Http::response(['id' => 999], 200),
            '*/linode/instances/123/migrate' => Http::response([], 200),
            '*/linode/instances/123/mutate' => Http::response([], 200),
        ]);

        expect(instance()->clone(['region' => 'eu-west'])->id)->toBe(999)
            ->and(instance()->migrate(['region' => 'eu-west']))->toBeTrue()
            ->and(instance()->mutate())->toBeTrue();
    });

    it('boots into rescue mode with a device map', function () {
        Http::fake(['*/linode/instances/123/rescue' => Http::response([], 200)]);

        instance()->rescue(['sda' => ['disk_id' => 1]]);

        Http::assertSent(fn ($r) => $r['devices'] === ['sda' => ['disk_id' => 1]]);
    });
});

describe('Networking and metrics', function () {
    it('reads networking information', function () {
        Http::fake(['*/linode/instances/123/ips' => Http::response(['ipv4' => ['public' => []]], 200)]);

        expect(instance()->ips())->toBeInstanceOf(ValueObject::class);
    });

    it('reads current stats', function () {
        Http::fake(['*/linode/instances/123/stats' => Http::response(['title' => 'now'], 200)]);

        expect(instance()->stats()->title)->toBe('now');
    });

    it('zero-pads the month for archived stats and transfer', function () {
        Http::fake([
            '*/linode/instances/123/stats/2026/03' => Http::response(['title' => 'march'], 200),
            '*/linode/instances/123/transfer/2026/03' => Http::response(['used' => 1], 200),
        ]);

        expect(instance()->stats(2026, 3)->title)->toBe('march')
            ->and(instance()->transfer(2026, 3)->used)->toBe(1);
    });

    it('paginates firewalls, nodebalancers and volumes', function () {
        Http::fake([
            '*/linode/instances/123/firewalls?*' => Http::response(['data' => [['id' => 1]], 'page' => 1, 'pages' => 1], 200),
            '*/linode/instances/123/nodebalancers?*' => Http::response(['data' => [['id' => 2]], 'page' => 1, 'pages' => 1], 200),
            '*/linode/instances/123/volumes?*' => Http::response(['data' => [['id' => 3]], 'page' => 1, 'pages' => 1], 200),
        ]);

        expect(instance()->firewalls()->all())->toHaveCount(1)
            ->and(instance()->nodeBalancers()->all())->toHaveCount(1)
            ->and(instance()->volumes()->all())->toHaveCount(1);
    });
});

describe('Backups', function () {
    it('takes a snapshot, enables and cancels', function () {
        Http::fake([
            '*/linode/instances/123/backups/enable' => Http::response([], 200),
            '*/linode/instances/123/backups/cancel' => Http::response([], 200),
            '*/linode/instances/123/backups' => Http::response(['id' => 1, 'label' => 'nightly'], 200),
        ]);

        expect(instance()->backups()->enable())->toBeTrue()
            ->and(instance()->backups()->cancel())->toBeTrue()
            ->and(instance()->backups()->snapshot('nightly')->label)->toBe('nightly');

        Http::assertSent(fn ($r) => $r->url() === 'https://api.linode.com/v4/linode/instances/123/backups'
            && $r['label'] === 'nightly');
    });

    it('restores to the owning instance by default', function () {
        Http::fake(['*/linode/instances/123/backups/55/restore' => Http::response([], 200)]);

        expect(instance()->backups()->restore(55))->toBeTrue();
        Http::assertSent(fn ($r) => $r['linode_id'] === 123 && $r['overwrite'] === false);
    });

    it('restores to another instance when asked', function () {
        Http::fake(['*/linode/instances/123/backups/55/restore' => Http::response([], 200)]);

        instance()->backups()->restore(55, toLinodeId: 777, overwrite: true);

        Http::assertSent(fn ($r) => $r['linode_id'] === 777 && $r['overwrite'] === true);
    });
});

describe('Disks', function () {
    it('binds to a disk without calling the api', function () {
        Http::fake();

        expect(instance()->disks()->find(456))->toBeInstanceOf(Disk::class);
        Http::assertNothingSent();
    });

    it('resizes a disk in MB', function () {
        Http::fake(['*/linode/instances/123/disks/456/resize' => Http::response([], 200)]);

        expect(instance()->disks()->find(456)->resize(81920))->toBeTrue();
        Http::assertSent(fn ($r) => $r['size'] === 81920);
    });

    it('lists and creates disks', function () {
        Http::fake([
            '*/linode/instances/123/disks?*' => Http::response(['data' => [['id' => 456]], 'page' => 1, 'pages' => 1], 200),
            '*/linode/instances/123/disks' => Http::response(['id' => 789], 201),
        ]);

        expect(instance()->disks()->all()->all())->toHaveCount(1)
            ->and(instance()->disks()->create(['size' => 1024])->id)->toBe(789);
    });
});

describe('Configuration profiles', function () {
    it('binds, lists and updates', function () {
        Http::fake([
            '*/linode/instances/123/configs?*' => Http::response(['data' => [['id' => 1]], 'page' => 1, 'pages' => 1], 200),
            '*/linode/instances/123/configs/1' => Http::response(['id' => 1, 'label' => 'boot'], 200),
        ]);

        expect(instance()->configs()->find(1))->toBeInstanceOf(ConfigProfile::class)
            ->and(instance()->configs()->all()->all())->toHaveCount(1)
            ->and(instance()->configs()->find(1)->update(['label' => 'boot'])->label)->toBe('boot');
    });
});

describe('Lookups', function () {
    it('lists types and kernels', function () {
        Http::fake([
            '*/linode/types?*' => Http::response(['data' => [['id' => 'g6-standard-1']], 'page' => 1, 'pages' => 1], 200),
            '*/linode/kernels?*' => Http::response(['data' => [['id' => 'linode/latest-64bit']], 'page' => 1, 'pages' => 1], 200),
        ]);

        $client = app(LinodeClient::class);

        expect($client->instances()->types()->all())->toHaveCount(1)
            ->and($client->instances()->kernels()->all())->toHaveCount(1);
    });
});
