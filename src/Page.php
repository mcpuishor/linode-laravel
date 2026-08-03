<?php

namespace Mcpuishor\LinodeLaravel;

use Countable;
use Illuminate\Support\Collection;
use IteratorAggregate;
use Traversable;

/**
 * A single page of a paginated Linode API collection.
 *
 * The Linode API wraps list responses as:
 * {"data": [...], "page": 1, "pages": 5, "results": 412}
 *
 * @implements IteratorAggregate<int, ValueObject>
 */
final readonly class Page implements Countable, IteratorAggregate
{
    /**
     * @param Collection<int, ValueObject> $data The records on this page.
     * @param int $page The current page number, 1-indexed.
     * @param int $pages The total number of pages available.
     * @param int $results The total number of records across all pages.
     */
    public function __construct(
        public Collection $data,
        public int $page,
        public int $pages,
        public int $results,
    ) {
    }

    /**
     * Build a Page from a decoded Linode list response.
     */
    public static function fromResponse(array $response): self
    {
        $data = $response['data'] ?? [];

        return new self(
            data: collect($data)->map(static fn (array $item): ValueObject => ValueObject::fromArray($item)),
            page: (int) ($response['page'] ?? 1),
            pages: (int) ($response['pages'] ?? 1),
            results: (int) ($response['results'] ?? count($data)),
        );
    }

    /**
     * Whether another page follows this one.
     */
    public function hasMorePages(): bool
    {
        return $this->page < $this->pages;
    }

    /**
     * The number of records on this page (not the total across all pages).
     */
    public function count(): int
    {
        return $this->data->count();
    }

    /**
     * @return Traversable<int, ValueObject>
     */
    public function getIterator(): Traversable
    {
        return $this->data->getIterator();
    }
}
