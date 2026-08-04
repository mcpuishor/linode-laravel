<?php

use Illuminate\Support\Facades\Http;
use Mcpuishor\LinodeLaravel\LinodeClient;
use Mcpuishor\LinodeLaravel\Transport;

beforeEach(function () {
    config(config_for_testing());
});

/**
 * Linode's action endpoints reject a bodyless request and a bare `[]` alike
 * with 400 {"reason":"Invalid JSON"}. They require an empty JSON object.
 *
 * These assert the raw body rather than the URL, because Http::fake() happily
 * accepts a body the real API would refuse — which is how this went unnoticed.
 */
describe('Payload-less action requests', function () {
    it('sends an empty json object, not an empty body', function () {
        Http::fake(['*' => Http::response([], 200)]);

        app(Transport::class)->post('databases/mysql/instances/123/suspend');

        Http::assertSent(fn ($request) => $request->body() === '{}');
    });

    it('does not send a json array for an empty payload', function () {
        Http::fake(['*' => Http::response([], 200)]);

        app(Transport::class)->post('databases/mysql/instances/123/resume');

        Http::assertSent(fn ($request) => $request->body() !== '[]' && $request->body() !== '');
    });

    it('applies to put and patch as well', function () {
        Http::fake(['*' => Http::response([], 200)]);

        app(Transport::class)->put('some/endpoint');
        app(Transport::class)->patch('some/endpoint');

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->body() === '{}');
    });

    it('still sends a real payload untouched', function () {
        Http::fake(['*' => Http::response([], 200)]);

        app(Transport::class)->post('linode/instances', ['label' => 'web-1']);

        Http::assertSent(fn ($request) => $request->body() === '{"label":"web-1"}');
    });
});

describe('Database cluster actions put {} on the wire', function () {
    it('covers suspend, resume and patch', function () {
        foreach (['suspend', 'resume', 'patch'] as $action) {
            Http::fake(['*' => Http::response([], 200)]);

            app(LinodeClient::class)->databases()->mysql()->find(123)->{$action}();

            Http::assertSent(function ($request) use ($action) {
                expect($request->body())->toBe('{}', "{$action}() must send {}");

                return true;
            });
        }
    });
});

describe('Instance actions put {} on the wire', function () {
    it('covers the payload-less power and lifecycle calls', function () {
        $calls = [
            'shutdown' => fn ($i) => $i->shutdown(),
            'boot'     => fn ($i) => $i->boot(),
            'reboot'   => fn ($i) => $i->reboot(),
            'mutate'   => fn ($i) => $i->mutate(),
            'rescue'   => fn ($i) => $i->rescue(),
            'migrate'  => fn ($i) => $i->migrate(),
        ];

        foreach ($calls as $name => $call) {
            Http::fake(['*' => Http::response([], 200)]);

            $call(app(LinodeClient::class)->instances()->find(123));

            Http::assertSent(function ($request) use ($name) {
                expect($request->body())->toBe('{}', "{$name}() must send {}");

                return true;
            });
        }
    });

    it('covers backup enable and cancel', function () {
        foreach (['enable', 'cancel'] as $action) {
            Http::fake(['*' => Http::response([], 200)]);

            app(LinodeClient::class)->instances()->find(123)->backups()->{$action}();

            Http::assertSent(function ($request) use ($action) {
                expect($request->body())->toBe('{}', "backups()->{$action}() must send {}");

                return true;
            });
        }
    });

    it('still sends real payloads when there is one', function () {
        Http::fake(['*' => Http::response([], 200)]);

        app(LinodeClient::class)->instances()->find(123)->boot(456);

        Http::assertSent(fn ($request) => $request->body() === '{"config_id":456}');
    });
});
