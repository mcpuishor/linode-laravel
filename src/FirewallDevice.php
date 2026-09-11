<?php

namespace Mcpuishor\LinodeLaravel;

/**
 * One device covered by a Cloud Firewall.
 *
 * Devices are created and deleted, never updated: to move an entity between
 * firewalls, delete the device on one and create it on the other.
 */
class FirewallDevice extends Item
{
    public function __construct(
        Transport $transport,
        public readonly int $firewallId,
        public readonly int $id,
    ) {
        parent::__construct($transport);
    }

    protected function endpoint(): string
    {
        return 'networking/firewalls/' . $this->firewallId . '/devices/' . $this->id;
    }

    public function delete(): bool
    {
        return $this->transport->delete($this->endpoint()) === [];
    }
}
