<?php

namespace Mcpuishor\LinodeLaravel;

/**
 * One port configuration on a NodeBalancer.
 */
class NodeBalancerConfig extends Item
{
    public function __construct(
        Transport $transport,
        public readonly int $nodeBalancerId,
        public readonly int $id,
    ) {
        parent::__construct($transport);
    }

    protected function endpoint(): string
    {
        return 'nodebalancers/' . $this->nodeBalancerId . '/configs/' . $this->id;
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
     * Replace this config and its whole backend pool in one call.
     *
     * @param array $data The config fields plus a `nodes` list. Any backend
     *                    not in the list is removed.
     */
    public function rebuild(array $data): ValueObject
    {
        return ValueObject::fromArray(
            $this->transport->post($this->endpoint() . '/rebuild', $data)
        );
    }

    /* -----------------------------------------------------------------
     | Sub-resources
     | ----------------------------------------------------------------- */

    public function nodes(): NodeBalancerNodes
    {
        return new NodeBalancerNodes($this->transport, $this->nodeBalancerId, $this->id);
    }
}
