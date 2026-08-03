<?php

use Illuminate\Support\Facades\Http;
use Mcpuishor\LinodeLaravel\LinodeClient;
use Mcpuishor\LinodeLaravel\Page;
use Mcpuishor\LinodeLaravel\ValueObject;

beforeEach(function () {
    config(config_for_testing());
});

describe('Automatic pagination', function () {
    it('walks every page transparently', function () {
        Http::fake([
            'https://api.linode.com/v4/linode/instances?*' => Http::sequence()
                ->push(['data' => [['id' => 1], ['id' => 2]], 'page' => 1, 'pages' => 3, 'results' => 5], 200)
                ->push(['data' => [['id' => 3], ['id' => 4]], 'page' => 2, 'pages' => 3, 'results' => 5], 200)
                ->push(['data' => [['id' => 5]], 'page' => 3, 'pages' => 3, 'results' => 5], 200),
        ]);

        $ids = app(LinodeClient::class)->instances()->all()
            ->map(fn (ValueObject $i) => $i->id)
            ->all();

        expect($ids)->toBe([1, 2, 3, 4, 5]);
    });

    it('does not overwrite records when pages share keys', function () {
        // Each page is 0-indexed by the API. Yielding with those keys would
        // collapse five records down to two.
        Http::fake([
            'https://api.linode.com/v4/linode/instances?*' => Http::sequence()
                ->push(['data' => [['id' => 1], ['id' => 2]], 'page' => 1, 'pages' => 2, 'results' => 4], 200)
                ->push(['data' => [['id' => 3], ['id' => 4]], 'page' => 2, 'pages' => 2, 'results' => 4], 200),
        ]);

        expect(app(LinodeClient::class)->instances()->all()->all())->toHaveCount(4);
    });

    it('stops when a page comes back empty even if more are claimed', function () {
        Http::fake([
            'https://api.linode.com/v4/linode/instances?*' => Http::sequence()
                ->push(['data' => [['id' => 1]], 'page' => 1, 'pages' => 99, 'results' => 1], 200)
                ->push(['data' => [], 'page' => 2, 'pages' => 99, 'results' => 1], 200),
        ]);

        expect(app(LinodeClient::class)->instances()->all()->all())->toHaveCount(1);
    });

    it('requests only the first page when the consumer stops early', function () {
        Http::fake([
            'https://api.linode.com/v4/linode/instances?*' => Http::sequence()
                ->push(['data' => [['id' => 1], ['id' => 2]], 'page' => 1, 'pages' => 50, 'results' => 100], 200)
                ->push(['data' => [['id' => 3]], 'page' => 2, 'pages' => 50, 'results' => 100], 200),
        ]);

        $first = app(LinodeClient::class)->instances()->all()->first();

        expect($first->id)->toBe(1);
        Http::assertSentCount(1);
    });

    it('sends the configured page size', function () {
        config(['linode.page_size' => 250]);

        Http::fake([
            'https://api.linode.com/v4/linode/instances?*' => Http::response(
                ['data' => [], 'page' => 1, 'pages' => 1, 'results' => 0], 200
            ),
        ]);

        app(LinodeClient::class)->instances()->all()->all();

        Http::assertSent(fn ($request) => $request['page_size'] === 250 && $request['page'] === 1);
    });
});

describe('Single page access', function () {
    it('exposes the pagination metadata', function () {
        Http::fake([
            'https://api.linode.com/v4/linode/instances?*' => Http::response([
                'data' => [['id' => 7]], 'page' => 2, 'pages' => 4, 'results' => 40,
            ], 200),
        ]);

        $page = app(LinodeClient::class)->instances()->page(2);

        expect($page)->toBeInstanceOf(Page::class)
            ->and($page->page)->toBe(2)
            ->and($page->pages)->toBe(4)
            ->and($page->results)->toBe(40)
            ->and($page->hasMorePages())->toBeTrue()
            ->and($page)->toHaveCount(1)
            ->and($page->data->first())->toBeInstanceOf(ValueObject::class);
    });

    it('requests the page that was asked for', function () {
        Http::fake([
            'https://api.linode.com/v4/linode/instances?*' => Http::response(
                ['data' => [], 'page' => 3, 'pages' => 3, 'results' => 0], 200
            ),
        ]);

        app(LinodeClient::class)->instances()->page(3, 25);

        Http::assertSent(fn ($request) => $request['page'] === 3 && $request['page_size'] === 25);
    });

    it('reports no further pages on the last one', function () {
        Http::fake([
            'https://api.linode.com/v4/linode/instances?*' => Http::response([
                'data' => [['id' => 1]], 'page' => 3, 'pages' => 3, 'results' => 3,
            ], 200),
        ]);

        expect(app(LinodeClient::class)->instances()->page(3)->hasMorePages())->toBeFalse();
    });
});
