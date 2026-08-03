<?php

namespace Mcpuishor\LinodeLaravel;

use Illuminate\Support\LazyCollection;
use Mcpuishor\LinodeLaravel\Exceptions\EngineNotSelectedException;
use Mcpuishor\LinodeLaravel\Exceptions\ResourceNotFoundException;
use Mcpuishor\LinodeLaravel\Exceptions\UnexpectedResponseException;

/**
 * Managed Databases.
 *
 * Without an engine this reads the account-wide "List Managed Databases"
 * endpoint. Selecting an engine with mysql() or postgresql() returns a new
 * instance scoped to that engine's endpoints; the original is untouched.
 */
class Database extends Resource
{
    protected ?DatabaseEngine $engine = null;

    /**
     * Scope a copy of this resource to MySQL.
     */
    public function mysql(): static
    {
        return $this->withEngine(DatabaseEngine::MySQL);
    }

    /**
     * Scope a copy of this resource to PostgreSQL.
     */
    public function postgresql(): static
    {
        return $this->withEngine(DatabaseEngine::PostgreSQL);
    }

    /**
     * The engine this resource is scoped to, if any.
     */
    public function engineType(): ?DatabaseEngine
    {
        return $this->engine;
    }

    /**
     * Engine-agnostic until an engine is selected.
     *
     * GET /databases/instances lists every Managed Database on the account
     * regardless of engine; the per-engine paths return richer detail.
     */
    protected function endpoint(): string
    {
        return $this->engine?->endpoint() ?? 'databases/instances';
    }

    /**
     * All Managed Database types.
     *
     * @return LazyCollection<int, ValueObject>
     */
    public function types(): LazyCollection
    {
        return $this->paginate('databases/types');
    }

    public function type(string $typeId): ValueObject
    {
        $result = $this->transport->get('databases/types/' . $typeId);

        return $result
            ? ValueObject::fromArray($result)
            : throw ResourceNotFoundException::for('Database type', $typeId);
    }

    /**
     * All Managed Database engines.
     *
     * @return LazyCollection<int, ValueObject>
     */
    public function engines(): LazyCollection
    {
        return $this->paginate('databases/engines');
    }

    public function engine(string $engineId): ValueObject
    {
        $result = $this->transport->get('databases/engines/' . $engineId);

        return $result
            ? ValueObject::fromArray($result)
            : throw ResourceNotFoundException::for('Database engine', $engineId);
    }

    /**
     * The advanced configuration parameters available for the selected engine.
     */
    public function config(): ValueObject
    {
        return ValueObject::fromArray(
            $this->transport->get($this->selectedEngine()->configEndpoint())
        );
    }

    /**
     * Bind to a database cluster without calling the API.
     *
     * Use this as the entry point for per-cluster work:
     * $linode->databases()->mysql()->find(123)->credentials();
     *
     * @throws EngineNotSelectedException
     */
    public function find(int $instanceId): ManagedDatabase
    {
        return new ManagedDatabase($this->transport, $this->selectedEngine(), $instanceId);
    }

    public function get(int $instanceId): ValueObject
    {
        $result = $this->transport->get($this->engineEndpoint() . '/' . $instanceId);

        return $result
            ? ValueObject::fromArray($result)
            : throw ResourceNotFoundException::for('Database', $instanceId);
    }

    public function create(array $data): ValueObject
    {
        $result = $this->transport->post($this->engineEndpoint(), $data);

        return $result
            ? ValueObject::fromArray($result)
            : throw UnexpectedResponseException::for('creating a database');
    }

    public function update(int $instanceId, array $data): ValueObject
    {
        $result = $this->transport->put($this->engineEndpoint() . '/' . $instanceId, $data);

        return $result
            ? ValueObject::fromArray($result)
            : throw UnexpectedResponseException::for('updating database ' . $instanceId);
    }

    public function delete(int $instanceId): bool
    {
        return $this->transport->delete($this->engineEndpoint() . '/' . $instanceId) === [];
    }

    /**
     * Return a copy scoped to the given engine, leaving this instance alone.
     */
    protected function withEngine(DatabaseEngine $engine): static
    {
        $clone = clone $this;
        $clone->engine = $engine;

        return $clone;
    }

    /**
     * The endpoint for operations that only exist per-engine.
     *
     * @throws EngineNotSelectedException
     */
    protected function engineEndpoint(): string
    {
        return $this->selectedEngine()->endpoint();
    }

    /**
     * @throws EngineNotSelectedException
     */
    protected function selectedEngine(): DatabaseEngine
    {
        return $this->engine ?? throw EngineNotSelectedException::make();
    }
}
