<?php

namespace Mcpuishor\LinodeLaravel;

use Illuminate\Support\LazyCollection;

/**
 * A single NodeBalancer.
 *
 * Obtained from NodeBalancers::find(), which does not itself call the API.
 */
class NodeBalancer extends Item
{
    public function __construct(
        Transport $transport,
        public readonly int $id,
    ) {
        parent::__construct($transport);
    }

    protected function endpoint(): string
    {
        return 'nodebalancers/' . $this->id;
    }

    public function update(array $data): ValueObject
    {
        return ValueObject::fromArray(
            $this->transport->put($this->endpoint(), $data)
        );
    }

    public function delete(): bool
    {
        return $this->transport->delete($this->endpoint()) === [];
    }

    /**
     * The region this balancer lives in.
     *
     * A NodeBalancer can only carry backends in its own region, so this is
     * the value to check before building a machine for it.
     */
    public function region(): string
    {
        return (string) $this->get()->region;
    }

    /**
     * Connection and traffic statistics.
     */
    public function stats(): ValueObject
    {
        return $this->read('stats');
    }

    /**
     * @return LazyCollection<int, ValueObject>
     */
    public function firewalls(): LazyCollection
    {
        return $this->paginate($this->endpoint() . '/firewalls');
    }

    /* -----------------------------------------------------------------
     | Sub-resources
     | ----------------------------------------------------------------- */

    public function configs(): NodeBalancerConfigs
    {
        return new NodeBalancerConfigs($this->transport, $this->id);
    }
}
