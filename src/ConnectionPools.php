<?php

namespace Mcpuishor\LinodeLaravel;

/**
 * Connection pools for one PostgreSQL Managed Database.
 *
 * Pools are addressed by name rather than by a numeric id.
 */
class ConnectionPools extends Resource
{
    public function __construct(
        Transport $transport,
        protected readonly int $instanceId,
    ) {
        parent::__construct($transport);
    }

    protected function endpoint(): string
    {
        return DatabaseEngine::PostgreSQL->endpoint() . '/' . $this->instanceId . '/connection-pools';
    }

    public function get(string $poolName): ValueObject
    {
        return ValueObject::fromArray(
            $this->transport->get($this->endpoint() . '/' . $poolName)
        );
    }

    public function create(array $data): ValueObject
    {
        return ValueObject::fromArray(
            $this->transport->post($this->endpoint(), $data)
        );
    }

    public function update(string $poolName, array $data): ValueObject
    {
        return ValueObject::fromArray(
            $this->transport->put($this->endpoint() . '/' . $poolName, $data)
        );
    }

    public function delete(string $poolName): bool
    {
        return $this->transport->delete($this->endpoint() . '/' . $poolName) === [];
    }
}
