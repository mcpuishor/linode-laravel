<?php
namespace Mcpuishor\LinodeLaravel;

use Illuminate\Support\LazyCollection;
use Mcpuishor\LinodeLaravel\Exceptions\ResourceNotFoundException;
use Mcpuishor\LinodeLaravel\Exceptions\UnexpectedResponseException;

class Instances extends Resource
{
    protected function endpoint(): string
    {
        return 'linode/instances';
    }

    /**
     * Bind to an instance without calling the API.
     *
     * Use this as the entry point for per-instance work:
     * $linode->instances()->find(123)->reboot();
     */
    public function find(int $instanceId): Instance
    {
        return new Instance($this->transport, $instanceId);
    }

    public function get(int $instanceId): ValueObject
    {
        $result = $this->transport->get($this->endpoint() . '/' . $instanceId);

        return $result
            ? ValueObject::fromArray($result)
            : throw ResourceNotFoundException::for('Instance', $instanceId);
    }

    public function create(array $data): ValueObject
    {
        $result = $this->transport->post($this->endpoint(), $data);

        return $result
            ? ValueObject::fromArray($result)
            : throw UnexpectedResponseException::for('creating an instance');
    }

    public function update(int $instanceId, array $data): ValueObject
    {
        return $this->find($instanceId)->update($data);
    }

    public function delete(int $instanceId): bool
    {
        return $this->find($instanceId)->delete();
    }

    /* -----------------------------------------------------------------
     | Lookups
     | ----------------------------------------------------------------- */

    /**
     * The available Linode types (plans).
     *
     * @return LazyCollection<int, ValueObject>
     */
    public function types(): LazyCollection
    {
        return $this->paginate('linode/types');
    }

    public function type(string $typeId): ValueObject
    {
        $result = $this->transport->get('linode/types/' . $typeId);

        return $result
            ? ValueObject::fromArray($result)
            : throw ResourceNotFoundException::for('Linode type', $typeId);
    }

    /**
     * The available kernels.
     *
     * @return LazyCollection<int, ValueObject>
     */
    public function kernels(): LazyCollection
    {
        return $this->paginate('linode/kernels');
    }

    public function kernel(string $kernelId): ValueObject
    {
        $result = $this->transport->get('linode/kernels/' . $kernelId);

        return $result
            ? ValueObject::fromArray($result)
            : throw ResourceNotFoundException::for('Kernel', $kernelId);
    }
}
