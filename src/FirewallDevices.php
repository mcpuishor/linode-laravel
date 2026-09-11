<?php

namespace Mcpuishor\LinodeLaravel;

/**
 * The devices one Cloud Firewall covers.
 *
 * A device wraps an entity — a Compute Instance or a NodeBalancer — and
 * carries its own id, distinct from the entity's. Linode issues that id when
 * the entity is attached, which is why the lookups here go by entity rather
 * than by device id: the entity id is the one callers already know.
 */
class FirewallDevices extends Resource
{
    public const TYPE_LINODE = 'linode';

    public const TYPE_NODEBALANCER = 'nodebalancer';

    public function __construct(
        Transport $transport,
        protected readonly int $firewallId,
    ) {
        parent::__construct($transport);
    }

    protected function endpoint(): string
    {
        return 'networking/firewalls/' . $this->firewallId . '/devices';
    }

    /**
     * Bind to a device without calling the API.
     */
    public function find(int $deviceId): FirewallDevice
    {
        return new FirewallDevice($this->transport, $this->firewallId, $deviceId);
    }

    public function get(int $deviceId): ValueObject
    {
        return $this->find($deviceId)->get();
    }

    /**
     * Put an entity behind this firewall.
     *
     * @param string $type One of the TYPE_* constants.
     */
    public function create(int $entityId, string $type = self::TYPE_LINODE): ValueObject
    {
        return ValueObject::fromArray(
            $this->transport->post($this->endpoint(), ['id' => $entityId, 'type' => $type])
        );
    }

    /**
     * The device wrapping this entity, or null when the firewall does not cover it.
     */
    public function findByEntity(int $entityId, string $type = self::TYPE_LINODE): ?ValueObject
    {
        return $this->all()->first(
            static function (ValueObject $device) use ($entityId, $type): bool {
                $entity = $device->get('entity');

                return $entity instanceof ValueObject
                    && (int) $entity->get('id') === $entityId
                    && $entity->get('type') === $type;
            }
        );
    }

    /**
     * Put an entity behind this firewall unless it already is.
     *
     * Safe to retry: a second call returns the device the first one made.
     */
    public function createUnlessEntity(int $entityId, string $type = self::TYPE_LINODE): ValueObject
    {
        return $this->findByEntity($entityId, $type) ?? $this->create($entityId, $type);
    }

    /**
     * Take an entity out from behind this firewall.
     *
     * Returns false when the firewall did not cover it, so a removal can be
     * re-run without first asking.
     */
    public function deleteByEntity(int $entityId, string $type = self::TYPE_LINODE): bool
    {
        $device = $this->findByEntity($entityId, $type);

        return $device !== null && $this->find((int) $device->id)->delete();
    }
}
