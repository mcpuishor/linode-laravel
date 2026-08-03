<?php

use Illuminate\Support\Facades\Http;
use Mcpuishor\LinodeLaravel\ConnectionPools;
use Mcpuishor\LinodeLaravel\Database;
use Mcpuishor\LinodeLaravel\DatabaseEngine;
use Mcpuishor\LinodeLaravel\Exceptions\EngineNotSelectedException;
use Mcpuishor\LinodeLaravel\LinodeClient;
use Mcpuishor\LinodeLaravel\ManagedDatabase;

beforeEach(function () {
    config(config_for_testing());
});

describe('Engine selection is immutable', function () {
    it('returns a new instance rather than mutating the original', function () {
        $databases = app(LinodeClient::class)->databases();

        $mysql = $databases->mysql();
        $postgres = $databases->postgresql();

        expect($databases->engineType())->toBeNull()
            ->and($mysql->engineType())->toBe(DatabaseEngine::MySQL)
            ->and($postgres->engineType())->toBe(DatabaseEngine::PostgreSQL)
            ->and($mysql)->not->toBe($postgres)
            ->and($mysql)->toBeInstanceOf(Database::class);
    });

    it('does not let a later engine choice leak into an earlier one', function () {
        $databases = app(LinodeClient::class)->databases();

        $mysql = $databases->mysql();
        $databases->postgresql();

        // Under the old mutable design this had silently become postgresql.
        expect($mysql->engineType())->toBe(DatabaseEngine::MySQL);
    });
});

describe('Binding to a cluster', function () {
    it('returns a handle without calling the api', function () {
        Http::fake();

        $db = app(LinodeClient::class)->databases()->mysql()->find(123);

        expect($db)->toBeInstanceOf(ManagedDatabase::class)
            ->and($db->id)->toBe(123)
            ->and($db->engine)->toBe(DatabaseEngine::MySQL);

        Http::assertNothingSent();
    });

    it('refuses to bind without an engine', function () {
        expect(fn () => app(LinodeClient::class)->databases()->find(123))
            ->toThrow(EngineNotSelectedException::class, 'No database engine selected');
    });
});

describe('SSL certificate honours the selected engine', function () {
    it('uses the mysql path for mysql', function () {
        Http::fake(['*/databases/mysql/instances/123/ssl' => Http::response(['ca_certificate' => 'mysql-ca'], 200)]);

        $ssl = app(LinodeClient::class)->databases()->mysql()->find(123)->ssl();

        expect($ssl->ca_certificate)->toBe('mysql-ca');
    });

    it('uses the postgresql path for postgresql', function () {
        // Previously this method hardcoded the mysql URL, so a postgresql
        // cluster silently returned the wrong certificate.
        Http::fake([
            '*/databases/postgresql/instances/123/ssl' => Http::response(['ca_certificate' => 'postgres-ca'], 200),
        ]);

        $ssl = app(LinodeClient::class)->databases()->postgresql()->find(123)->ssl();

        expect($ssl->ca_certificate)->toBe('postgres-ca');
        Http::assertSent(fn ($r) => $r->url() === 'https://api.linode.com/v4/databases/postgresql/instances/123/ssl');
    });
});

describe('Cluster operations', function () {
    it('suspends, resumes and patches', function () {
        Http::fake([
            '*/databases/mysql/instances/123/suspend' => Http::response([], 200),
            '*/databases/mysql/instances/123/resume' => Http::response([], 200),
            '*/databases/mysql/instances/123/patch' => Http::response([], 200),
        ]);

        $db = app(LinodeClient::class)->databases()->mysql()->find(123);

        expect($db->suspend())->toBeTrue()
            ->and($db->resume())->toBeTrue()
            ->and($db->patch())->toBeTrue();
    });

    it('resets credentials with POST, not PUT', function () {
        Http::fake([
            '*/databases/mysql/instances/123/credentials/reset' => Http::response([], 200),
            '*/databases/mysql/instances/123/credentials' => Http::response(
                ['username' => 'linroot', 'password' => 'fresh'], 200
            ),
        ]);

        $credentials = app(LinodeClient::class)->databases()->mysql()->find(123)->resetCredentials();

        expect($credentials->password)->toBe('fresh');
        Http::assertSent(fn ($r) => $r->method() === 'POST'
            && $r->url() === 'https://api.linode.com/v4/databases/mysql/instances/123/credentials/reset');
    });
});

describe('Connection pools', function () {
    it('work on postgresql', function () {
        Http::fake([
            '*/databases/postgresql/instances/123/connection-pools?*' => Http::response(
                ['data' => [['name' => 'pool-1']], 'page' => 1, 'pages' => 1], 200
            ),
        ]);

        $pools = app(LinodeClient::class)->databases()->postgresql()->find(123)->connectionPools();

        expect($pools)->toBeInstanceOf(ConnectionPools::class)
            ->and($pools->all()->all())->toHaveCount(1);
    });

    it('are rejected on mysql clusters', function () {
        expect(fn () => app(LinodeClient::class)->databases()->mysql()->find(123)->connectionPools())
            ->toThrow(EngineNotSelectedException::class, 'only available on PostgreSQL');
    });

    it('address a pool by name', function () {
        Http::fake([
            '*/databases/postgresql/instances/123/connection-pools/reporting' => Http::response(
                ['name' => 'reporting'], 200
            ),
        ]);

        $pool = app(LinodeClient::class)->databases()->postgresql()->find(123)
            ->connectionPools()->get('reporting');

        expect($pool->name)->toBe('reporting');
    });
});

describe('Engine-agnostic listing', function () {
    it('lists every database when no engine is selected', function () {
        // GET /databases/instances is a real endpoint: it returns clusters of
        // every engine on the account.
        Http::fake([
            'https://api.linode.com/v4/databases/instances?*' => Http::response(
                ['data' => [['id' => 1, 'engine' => 'mysql'], ['id' => 2, 'engine' => 'postgresql']],
                 'page' => 1, 'pages' => 1, 'results' => 2], 200
            ),
        ]);

        expect(app(LinodeClient::class)->databases()->all()->all())->toHaveCount(2);
    });

    it('reads the advanced configuration parameters per engine', function () {
        Http::fake(['*/databases/mysql/config' => Http::response(['binlog_retention_period' => 600], 200)]);

        expect(app(LinodeClient::class)->databases()->mysql()->config()->binlog_retention_period)->toBe(600);
    });
});
