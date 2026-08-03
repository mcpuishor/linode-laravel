<?php

namespace Mcpuishor\LinodeLaravel;

/**
 * The configuration profiles belonging to one Compute Instance.
 */
class ConfigProfiles extends Resource
{
    public function __construct(
        Transport $transport,
        protected readonly int $linodeId,
    ) {
        parent::__construct($transport);
    }

    protected function endpoint(): string
    {
        return 'linode/instances/' . $this->linodeId . '/configs';
    }

    /**
     * Bind to a configuration profile without calling the API.
     */
    public function find(int $configId): ConfigProfile
    {
        return new ConfigProfile($this->transport, $this->linodeId, $configId);
    }

    public function get(int $configId): ValueObject
    {
        return $this->find($configId)->get();
    }

    public function create(array $data): ValueObject
    {
        return ValueObject::fromArray(
            $this->transport->post($this->endpoint(), $data)
        );
    }
}
