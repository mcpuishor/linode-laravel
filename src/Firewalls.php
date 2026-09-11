<?php

namespace Mcpuishor\LinodeLaravel;

use Mcpuishor\LinodeLaravel\Exceptions\ResourceNotFoundException;
use Mcpuishor\LinodeLaravel\Exceptions\UnexpectedResponseException;

/**
 * The account's Cloud Firewalls.
 */
class Firewalls extends Resource
{
    protected function endpoint(): string
    {
        return 'networking/firewalls';
    }

    /**
     * Bind to a firewall without calling the API.
     */
    public function find(int $firewallId): Firewall
    {
        return new Firewall($this->transport, $firewallId);
    }

    public function get(int $firewallId): ValueObject
    {
        $result = $this->transport->get($this->endpoint() . '/' . $firewallId);

        return $result
            ? ValueObject::fromArray($result)
            : throw ResourceNotFoundException::for('Firewall', $firewallId);
    }

    /**
     * @param array $data label and rules are required; devices and tags are optional.
     */
    public function create(array $data): ValueObject
    {
        $result = $this->transport->post($this->endpoint(), $data);

        return $result
            ? ValueObject::fromArray($result)
            : throw UnexpectedResponseException::for('creating a Firewall');
    }

    public function update(int $firewallId, array $data): ValueObject
    {
        return $this->find($firewallId)->update($data);
    }

    public function delete(int $firewallId): bool
    {
        return $this->find($firewallId)->delete();
    }
}
