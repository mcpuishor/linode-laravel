<?php

namespace Mcpuishor\LinodeLaravel\Concerns;

use Generator;
use Illuminate\Support\LazyCollection;
use Mcpuishor\LinodeLaravel\Page;

/**
 * Reading Linode's paginated list endpoints.
 *
 * Expects the using class to expose a $transport property.
 */
trait PaginatesEndpoints
{
    /**
     * Lazily walk every page of a paginated endpoint.
     *
     * Pages are fetched on demand as the collection is iterated, so only one
     * page is held in memory at a time. Note the standard LazyCollection
     * caveat: iterating the result twice re-requests it.
     *
     * @return LazyCollection<int, \Mcpuishor\LinodeLaravel\ValueObject>
     */
    protected function paginate(string $endpoint, array $query = []): LazyCollection
    {
        return LazyCollection::make(function () use ($endpoint, $query): Generator {
            $current = 1;

            do {
                $page = $this->fetchPage($endpoint, $current, query: $query);

                // Yielded without keys on purpose: `yield from` would restart
                // the keys at 0 on every page and silently overwrite earlier
                // records when the result is materialised.
                foreach ($page->data as $record) {
                    yield $record;
                }

                // Defends against an endpoint reporting more pages than it can
                // actually serve, which would otherwise never terminate.
                if ($page->data->isEmpty()) {
                    break;
                }

                $current++;
            } while ($page->hasMorePages());
        });
    }

    /**
     * Fetch a single page of a paginated endpoint.
     */
    protected function fetchPage(
        string $endpoint,
        int $page = 1,
        ?int $pageSize = null,
        array $query = [],
    ): Page {
        $pageSize ??= config('linode.page_size');

        $query['page'] = $page;

        if ($pageSize !== null) {
            $query['page_size'] = (int) $pageSize;
        }

        return Page::fromResponse(
            $this->transport->get($endpoint, $query)
        );
    }
}
