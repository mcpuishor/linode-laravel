<?php

use Illuminate\Support\Facades\Http;
use Mcpuishor\LinodeLaravel\Exceptions\ResourceNotFoundException;
use Mcpuishor\LinodeLaravel\LinodeClient;
use Mcpuishor\LinodeLaravel\NodeBalancer;
use Mcpuishor\LinodeLaravel\NodeBalancerConfig;
use Mcpuishor\LinodeLaravel\NodeBalancerNode;
use Mcpuishor\LinodeLaravel\NodeBalancers;
use Mcpuishor\LinodeLaravel\ValueObject;

beforeEach(function () {
    config(config_for_testing());
});

function balancers(): NodeBalancers
{
    return app(LinodeClient::class)->nodeBalancers();
}

function nodes(): \Mcpuishor\LinodeLaravel\NodeBalancerNodes
{
    return balancers()->find(10)->configs()->find(20)->nodes();
}

const BALANCER_URL = 'https://api.linode.com/v4/nodebalancers/10';
const NODES_URL = BALANCER_URL . '/configs/20/nodes';

function pageOf(array $records): array
{
    return ['data' => $records, 'page' => 1, 'pages' => 1, 'results' => count($records)];
}

describe('NodeBalancers', function () {
    it('lists, gets, creates, updates and deletes', function () {
        Http::fake([
            '*/nodebalancers?*' => Http::response(pageOf([['id' => 10]]), 200),
            '*/nodebalancers/10' => Http::sequence()
                ->push(['id' => 10, 'region' => 'eu-central'], 200)
                ->push(['id' => 10, 'label' => 'renamed'], 200)
                ->push([], 200),
            '*/nodebalancers' => Http::response(['id' => 11, 'region' => 'eu-central'], 200),
        ]);

        expect(balancers()->all()->all())->toHaveCount(1)
            ->and(balancers()->get(10)->region)->toBe('eu-central')
            ->and(balancers()->create(['region' => 'eu-central'])->id)->toBe(11)
            ->and(balancers()->update(10, ['label' => 'renamed'])->label)->toBe('renamed')
            ->and(balancers()->delete(10))->toBeTrue();

        Http::assertSent(fn ($r) => $r->method() === 'POST'
            && $r->url() === 'https://api.linode.com/v4/nodebalancers'
            && $r['region'] === 'eu-central');
        Http::assertSent(fn ($r) => $r->method() === 'DELETE' && $r->url() === BALANCER_URL);
    });

    it('throws when a balancer comes back empty', function () {
        Http::fake(['*/nodebalancers/10' => Http::response([], 200)]);

        expect(fn () => balancers()->get(10))
            ->toThrow(ResourceNotFoundException::class, 'NodeBalancer [10] was not found');
    });

    it('lists the available types', function () {
        Http::fake(['*/nodebalancers/types?*' => Http::response(pageOf([['id' => 'nodebalancer']]), 200)]);

        expect(balancers()->types()->first()->id)->toBe('nodebalancer');
    });
});

describe('One NodeBalancer', function () {
    it('binds without calling the api', function () {
        Http::fake();

        expect(balancers()->find(10))->toBeInstanceOf(NodeBalancer::class)
            ->and(balancers()->find(10)->id)->toBe(10);

        Http::assertNothingSent();
    });

    it('reads its region', function () {
        Http::fake(['*/nodebalancers/10' => Http::response(['id' => 10, 'region' => 'eu-central'], 200)]);

        expect(balancers()->find(10)->region())->toBe('eu-central');
    });

    it('reads stats and firewalls', function () {
        Http::fake([
            '*/nodebalancers/10/stats' => Http::response(['title' => 'now'], 200),
            '*/nodebalancers/10/firewalls?*' => Http::response(pageOf([['id' => 5]]), 200),
        ]);

        expect(balancers()->find(10)->stats()->title)->toBe('now')
            ->and(balancers()->find(10)->firewalls()->all())->toHaveCount(1);
    });
});

describe('Configs', function () {
    it('binds, lists, gets, creates, updates and deletes', function () {
        Http::fake([
            '*/nodebalancers/10/configs?*' => Http::response(pageOf([['id' => 20]]), 200),
            '*/nodebalancers/10/configs/20' => Http::sequence()
                ->push(['id' => 20, 'port' => 80], 200)
                ->push(['id' => 20, 'port' => 443], 200)
                ->push([], 200),
            '*/nodebalancers/10/configs' => Http::response(['id' => 21, 'port' => 8080], 200),
        ]);

        $configs = balancers()->find(10)->configs();

        expect($configs->find(20))->toBeInstanceOf(NodeBalancerConfig::class)
            ->and($configs->all()->all())->toHaveCount(1)
            ->and($configs->get(20)->port)->toBe(80)
            ->and($configs->create(['port' => 8080])->id)->toBe(21)
            ->and($configs->find(20)->update(['port' => 443])->port)->toBe(443)
            ->and($configs->find(20)->delete())->toBeTrue();
    });

    it('rebuilds a config with its whole pool', function () {
        Http::fake(['*/nodebalancers/10/configs/20/rebuild' => Http::response(['id' => 20], 200)]);

        $nodes = [['label' => 'a', 'address' => '192.168.0.1:80']];

        expect(balancers()->find(10)->configs()->find(20)->rebuild(['port' => 80, 'nodes' => $nodes])->id)->toBe(20);

        Http::assertSent(fn ($r) => $r->method() === 'POST' && $r['nodes'] === $nodes);
    });
});

describe('Backend nodes', function () {
    it('binds without calling the api', function () {
        Http::fake();

        $node = nodes()->find(30);

        expect($node)->toBeInstanceOf(NodeBalancerNode::class)
            ->and($node->nodeBalancerId)->toBe(10)
            ->and($node->configId)->toBe(20)
            ->and($node->id)->toBe(30);

        Http::assertNothingSent();
    });

    it('creates with label and address, accepting by default', function () {
        Http::fake([NODES_URL => Http::response(['id' => 30, 'address' => '192.168.0.5:8080'], 200)]);

        expect(nodes()->create('web-1', '192.168.0.5:8080')->id)->toBe(30);

        Http::assertSent(fn ($r) => $r->method() === 'POST'
            && $r->url() === NODES_URL
            && $r['label'] === 'web-1'
            && $r['address'] === '192.168.0.5:8080'
            && ! isset($r['mode']));
    });

    it('passes weight and mode through on create', function () {
        Http::fake([NODES_URL => Http::response(['id' => 30], 200)]);

        nodes()->create('web-1', '192.168.0.5:8080', ['weight' => 50, 'mode' => NodeBalancerNode::MODE_BACKUP]);

        Http::assertSent(fn ($r) => $r['weight'] === 50 && $r['mode'] === 'backup');
    });

    it('lists, gets, updates and deletes', function () {
        Http::fake([
            NODES_URL . '?*' => Http::response(pageOf([['id' => 30], ['id' => 31]]), 200),
            NODES_URL . '/30' => Http::sequence()
                ->push(['id' => 30, 'status' => 'UP'], 200)
                ->push(['id' => 30, 'weight' => 10], 200)
                ->push([], 200),
        ]);

        expect(nodes()->all()->all())->toHaveCount(2)
            ->and(nodes()->get(30)->status)->toBe('UP')
            ->and(nodes()->find(30)->update(['weight' => 10])->weight)->toBe(10)
            ->and(nodes()->find(30)->delete())->toBeTrue();
    });

    it('sets each mode with a PUT of just the mode', function () {
        Http::fake([NODES_URL . '/30' => Http::response(['id' => 30, 'mode' => 'drain'], 200)]);

        $node = nodes()->find(30);

        expect($node->drain())->toBeInstanceOf(ValueObject::class);
        $node->accept();
        $node->reject();
        $node->backup();
        $node->setMode(NodeBalancerNode::MODE_DRAIN);

        $modes = [];
        Http::assertSent(function ($r) use (&$modes) {
            $modes[] = $r['mode'];

            return $r->method() === 'PUT' && $r->url() === NODES_URL . '/30' && array_keys($r->data()) === ['mode'];
        });

        expect($modes)->toBe(['drain', 'accept', 'reject', 'backup', 'drain']);
    });

    it('reports UP and DOWN as observed', function () {
        Http::fake([NODES_URL . '/30' => Http::sequence()
            ->push(['id' => 30, 'status' => 'UP'], 200)
            ->push(['id' => 30, 'status' => 'DOWN'], 200),
        ]);

        expect(nodes()->find(30)->status())->toBe(NodeBalancerNode::STATUS_UP)
            ->and(nodes()->find(30)->status())->toBe(NodeBalancerNode::STATUS_DOWN);
    });

    it('reports anything else as unknown rather than guessing', function () {
        Http::fake([NODES_URL . '/30' => Http::sequence()
            ->push(['id' => 30, 'status' => 'MAINT'], 200)
            ->push(['id' => 30], 200),
        ]);

        expect(nodes()->find(30)->status())->toBe(NodeBalancerNode::STATUS_UNKNOWN)
            ->and(nodes()->find(30)->status())->toBe(NodeBalancerNode::STATUS_UNKNOWN);
    });
});

describe('Finding a backend by address', function () {
    it('walks every page and returns the match', function () {
        Http::fake([
            NODES_URL . '?page=1*' => Http::response(['data' => [['id' => 30, 'address' => '192.168.0.1:8080']], 'page' => 1, 'pages' => 2], 200),
            NODES_URL . '?page=2*' => Http::response(['data' => [['id' => 31, 'address' => '192.168.0.2:8080']], 'page' => 2, 'pages' => 2], 200),
        ]);

        expect(nodes()->findByAddress('192.168.0.2:8080')->id)->toBe(31);
        Http::assertSentCount(2);
    });

    it('stops at the first match', function () {
        Http::fake([
            NODES_URL . '?page=1*' => Http::response(['data' => [['id' => 30, 'address' => '192.168.0.1:8080']], 'page' => 1, 'pages' => 2], 200),
            NODES_URL . '?page=2*' => Http::response(['data' => [['id' => 31, 'address' => '192.168.0.2:8080']], 'page' => 2, 'pages' => 2], 200),
        ]);

        expect(nodes()->findByAddress('192.168.0.1:8080')->id)->toBe(30);
        Http::assertSentCount(1);
    });

    it('returns null when nothing listens there', function () {
        Http::fake([NODES_URL . '?*' => Http::response(pageOf([['id' => 30, 'address' => '192.168.0.1:8080']]), 200)]);

        expect(nodes()->findByAddress('10.0.0.9:8080'))->toBeNull();
    });

    it('does not create a second backend on an address already in the pool', function () {
        Http::fake([
            NODES_URL . '?*' => Http::response(pageOf([['id' => 30, 'address' => '192.168.0.1:8080']]), 200),
            NODES_URL => Http::response(['id' => 99], 200),
        ]);

        expect(nodes()->createUnlessAddress('web-1', '192.168.0.1:8080')->id)->toBe(30);
        Http::assertNotSent(fn ($r) => $r->method() === 'POST');
    });

    it('creates the backend when the address is new', function () {
        Http::fake([
            NODES_URL . '?*' => Http::response(pageOf([]), 200),
            NODES_URL => Http::response(['id' => 99, 'address' => '192.168.0.9:8080'], 200),
        ]);

        expect(nodes()->createUnlessAddress('web-9', '192.168.0.9:8080', ['weight' => 1])->id)->toBe(99);
        Http::assertSent(fn ($r) => $r->method() === 'POST' && $r['label'] === 'web-9' && $r['weight'] === 1);
    });
});
