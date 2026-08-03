<?php

namespace Mcpuishor\LinodeLaravel;

use Mcpuishor\LinodeLaravel\Concerns\PaginatesEndpoints;

/**
 * A handle bound to one already-identified record.
 *
 * Constructing a handle performs no HTTP call — it only remembers which
 * record subsequent calls should act on.
 */
abstract class Item
{
    use PaginatesEndpoints;

    public function __construct(
        protected readonly Transport $transport,
    ) {
    }

    /**
     * The API path for this record, e.g. "linode/instances/123".
     */
    abstract protected function endpoint(): string;

    /**
     * Fetch this record.
     */
    public function get(): ValueObject
    {
        return ValueObject::fromArray(
            $this->transport->get($this->endpoint())
        );
    }

    /**
     * POST to a sub-path of this record and report whether it succeeded.
     *
     * Linode's action endpoints answer with an empty body on success.
     */
    protected function action(string $path, array $data = []): bool
    {
        return $this->transport->post($this->endpoint() . '/' . $path, $data) === [];
    }

    /**
     * Read a sub-path of this record as a single object.
     */
    protected function read(string $path): ValueObject
    {
        return ValueObject::fromArray(
            $this->transport->get($this->endpoint() . '/' . $path)
        );
    }
}
