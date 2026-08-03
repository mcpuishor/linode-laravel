<?php

namespace Mcpuishor\LinodeLaravel;

/**
 * A single disk on a Compute Instance.
 */
class Disk extends Item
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
        return 'linode/instances/' . $this->linodeId . '/disks/' . $this->id;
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
     * @param int $size The desired size in MB.
     */
    public function resize(int $size): bool
    {
        return $this->action('resize', ['size' => $size]);
    }

    /**
     * Reset the root password of the OS installed on this disk.
     */
    public function resetPassword(string $password): bool
    {
        return $this->action('password', ['password' => $password]);
    }

    /**
     * Copy this disk onto another Linode.
     */
    public function clone(array $data = []): ValueObject
    {
        return ValueObject::fromArray(
            $this->transport->post($this->endpoint() . '/clone', $data)
        );
    }
}
