<?php

namespace Mcpuishor\LinodeLaravel;

/**
 * The port configurations of one NodeBalancer.
 *
 * Each config is one listening port with its own protocol, health check and
 * backend pool.
 */
class NodeBalancerConfigs extends Resource
{
    public function __construct(
        Transport $transport,
        protected readonly int $nodeBalancerId,
    ) {
        parent::__construct($transport);
    }

    protected function endpoint(): string
    {
        return 'nodebalancers/' . $this->nodeBalancerId . '/configs';
    }

    /**
     * Bind to a config without calling the API.
     */
    public function find(int $configId): NodeBalancerConfig
    {
        return new NodeBalancerConfig($this->transport, $this->nodeBalancerId, $configId);
    }

    public function get(int $configId): ValueObject
    {
        return $this->find($configId)->get();
    }

    /**
     * @param array $data port, protocol, algorithm, stickiness, check_*,
     *                    cipher_suite, ssl_cert, ssl_key, proxy_protocol.
     */
    public function create(array $data): ValueObject
    {
        return ValueObject::fromArray(
            $this->transport->post($this->endpoint(), $data)
        );
    }
}
