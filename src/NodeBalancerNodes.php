<?php

namespace Mcpuishor\LinodeLaravel;

/**
 * The backend pool of one NodeBalancer config.
 */
class NodeBalancerNodes extends Resource
{
    public function __construct(
        Transport $transport,
        protected readonly int $nodeBalancerId,
        protected readonly int $configId,
    ) {
        parent::__construct($transport);
    }

    protected function endpoint(): string
    {
        return 'nodebalancers/' . $this->nodeBalancerId . '/configs/' . $this->configId . '/nodes';
    }

    /**
     * Bind to a backend without calling the API.
     */
    public function find(int $nodeId): NodeBalancerNode
    {
        return new NodeBalancerNode($this->transport, $this->nodeBalancerId, $this->configId, $nodeId);
    }

    public function get(int $nodeId): ValueObject
    {
        return $this->find($nodeId)->get();
    }

    /**
     * Add a backend to the pool.
     *
     * @param string $address The backend's private address and port, e.g. "192.168.1.10:8080".
     * @param array $options weight (1-255) and mode (accept, reject, drain, backup).
     */
    public function create(string $label, string $address, array $options = []): ValueObject
    {
        return ValueObject::fromArray(
            $this->transport->post($this->endpoint(), [
                'label' => $label,
                'address' => $address,
            ] + $options)
        );
    }

    /**
     * The backend listening on this address, or null when there is none.
     *
     * The pool is keyed by address in practice: two backends on one address
     * make the balancer's own health check ambiguous, so this is the check
     * to make before adding one.
     */
    public function findByAddress(string $address): ?ValueObject
    {
        return $this->all()->first(
            static fn (ValueObject $node): bool => $node->get('address') === $address
        );
    }

    /**
     * Add a backend unless one already listens on the address.
     *
     * Safe to retry: a second call returns the backend the first one made.
     *
     * @param array $options weight (1-255) and mode (accept, reject, drain, backup).
     */
    public function createUnlessAddress(string $label, string $address, array $options = []): ValueObject
    {
        return $this->findByAddress($address) ?? $this->create($label, $address, $options);
    }
}
