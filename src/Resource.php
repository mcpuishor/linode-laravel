<?php

namespace Mcpuishor\LinodeLaravel;

use Illuminate\Support\LazyCollection;
use Mcpuishor\LinodeLaravel\Concerns\PaginatesEndpoints;

/**
 * A collection endpoint: something you can list and page through.
 */
abstract class Resource
{
    use PaginatesEndpoints;

    public function __construct(
        protected readonly Transport $transport,
    ) {
    }

    /**
     * The API path this resource is rooted at, e.g. "linode/instances".
     */
    abstract protected function endpoint(): string;

    /**
     * Every record across every page, fetched lazily.
     *
     * @return LazyCollection<int, ValueObject>
     */
    public function all(): LazyCollection
    {
        return $this->paginate($this->endpoint());
    }

    /**
     * A single page of records, with pagination metadata alongside.
     *
     * @param int $page The 1-indexed page to fetch.
     * @param int|null $pageSize Records per page; defaults to config('linode.page_size').
     */
    public function page(int $page = 1, ?int $pageSize = null): Page
    {
        return $this->fetchPage($this->endpoint(), $page, $pageSize);
    }
}
