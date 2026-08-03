<?php

namespace Mcpuishor\LinodeLaravel;

use Mcpuishor\LinodeLaravel\Exceptions\EngineNotSelectedException;

/**
 * A single Managed Database cluster.
 *
 * Obtained from Database::find(), which does not itself call the API.
 */
class ManagedDatabase extends Item
{
    public function __construct(
        Transport $transport,
        public readonly DatabaseEngine $engine,
        public readonly int $id,
    ) {
        parent::__construct($transport);
    }

    protected function endpoint(): string
    {
        return $this->engine->endpoint() . '/' . $this->id;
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

    public function suspend(): bool
    {
        return $this->action('suspend');
    }

    public function resume(): bool
    {
        return $this->action('resume');
    }

    /**
     * Apply the latest security and maintenance patches to the cluster.
     */
    public function patch(): bool
    {
        return $this->action('patch');
    }

    public function credentials(): ValueObject
    {
        return $this->read('credentials');
    }

    /**
     * Reset the root credentials, then return the newly generated pair.
     */
    public function resetCredentials(): ValueObject
    {
        // The API defines this as POST; a PUT here silently fails.
        $this->action('credentials/reset');

        return $this->credentials();
    }

    /**
     * The cluster's CA certificate.
     */
    public function ssl(): ValueObject
    {
        return $this->read('ssl');
    }

    /**
     * Connection pools, which PostgreSQL clusters support and MySQL does not.
     *
     * @throws EngineNotSelectedException
     */
    public function connectionPools(): ConnectionPools
    {
        if ($this->engine !== DatabaseEngine::PostgreSQL) {
            throw new EngineNotSelectedException(
                'Connection pools are only available on PostgreSQL Managed Databases.'
            );
        }

        return new ConnectionPools($this->transport, $this->id);
    }
}
