<?php

namespace Mcpuishor\LinodeLaravel;

use Illuminate\Support\LazyCollection;
use Mcpuishor\LinodeLaravel\Exceptions\ResourceNotFoundException;
use Mcpuishor\LinodeLaravel\Exceptions\UnexpectedResponseException;

/**
 * The account's NodeBalancers.
 */
class NodeBalancers extends Resource
{
    protected function endpoint(): string
    {
        return 'nodebalancers';
    }

    /**
     * Bind to a NodeBalancer without calling the API.
     *
     * $linode->nodeBalancers()->find(123)->configs()->find(456)->nodes()->all();
     */
    public function find(int $nodeBalancerId): NodeBalancer
    {
        return new NodeBalancer($this->transport, $nodeBalancerId);
    }

    public function get(int $nodeBalancerId): ValueObject
    {
        $result = $this->transport->get($this->endpoint() . '/' . $nodeBalancerId);

        return $result
            ? ValueObject::fromArray($result)
            : throw ResourceNotFoundException::for('NodeBalancer', $nodeBalancerId);
    }

    /**
     * @param array $data region is required; label, client_conn_throttle,
     *                    firewall_id, tags and configs are optional.
     */
    public function create(array $data): ValueObject
    {
        $result = $this->transport->post($this->endpoint(), $data);

        return $result
            ? ValueObject::fromArray($result)
            : throw UnexpectedResponseException::for('creating a NodeBalancer');
    }

    public function update(int $nodeBalancerId, array $data): ValueObject
    {
        return $this->find($nodeBalancerId)->update($data);
    }

    public function delete(int $nodeBalancerId): bool
    {
        return $this->find($nodeBalancerId)->delete();
    }

    /**
     * The available NodeBalancer types (plans).
     *
     * @return LazyCollection<int, ValueObject>
     */
    public function types(): LazyCollection
    {
        return $this->paginate('nodebalancers/types');
    }
}
