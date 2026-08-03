<?php

namespace Mcpuishor\LinodeLaravel;

/**
 * A single configuration profile on a Compute Instance.
 */
class ConfigProfile extends Item
{
    public function __construct(
        Transport $transport,
        public readonly int $linodeId,
        public readonly int $id,
    ) {
        parent::__construct($transport);
    }

    protected function endpoint(): string
    {
        return 'linode/instances/' . $this->linodeId . '/configs/' . $this->id;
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
}
