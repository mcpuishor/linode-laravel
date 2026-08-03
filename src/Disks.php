<?php

namespace Mcpuishor\LinodeLaravel;

/**
 * The disks belonging to one Compute Instance.
 */
class Disks extends Resource
{
    public function __construct(
        Transport $transport,
        protected readonly int $linodeId,
    ) {
        parent::__construct($transport);
    }

    protected function endpoint(): string
    {
        return 'linode/instances/' . $this->linodeId . '/disks';
    }

    /**
     * Bind to a disk without calling the API.
     */
    public function find(int $diskId): Disk
    {
        return new Disk($this->transport, $this->linodeId, $diskId);
    }

    public function get(int $diskId): ValueObject
    {
        return $this->find($diskId)->get();
    }

    public function create(array $data): ValueObject
    {
        return ValueObject::fromArray(
            $this->transport->post($this->endpoint(), $data)
        );
    }
}
