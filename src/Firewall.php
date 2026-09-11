<?php

namespace Mcpuishor\LinodeLaravel;

/**
 * A single Cloud Firewall.
 *
 * Obtained from Firewalls::find(), which does not itself call the API.
 */
class Firewall extends Item
{
    public const STATUS_ENABLED = 'enabled';

    public const STATUS_DISABLED = 'disabled';

    public function __construct(
        Transport $transport,
        public readonly int $id,
    ) {
        parent::__construct($transport);
    }

    protected function endpoint(): string
    {
        return 'networking/firewalls/' . $this->id;
    }

    /**
     * @param array $data label, status (enabled|disabled), tags.
     */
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

    public function enable(): ValueObject
    {
        return $this->update(['status' => self::STATUS_ENABLED]);
    }

    public function disable(): ValueObject
    {
        return $this->update(['status' => self::STATUS_DISABLED]);
    }

    /* -----------------------------------------------------------------
     | Rules
     | ----------------------------------------------------------------- */

    /**
     * The inbound and outbound rule sets and their default policies.
     */
    public function rules(): ValueObject
    {
        return $this->read('rules');
    }

    /**
     * Replace the rule sets.
     *
     * @param array $rules inbound, inbound_policy, outbound, outbound_policy.
     */
    public function updateRules(array $rules): ValueObject
    {
        return ValueObject::fromArray(
            $this->transport->put($this->endpoint() . '/rules', $rules)
        );
    }

    /* -----------------------------------------------------------------
     | Sub-resources
     | ----------------------------------------------------------------- */

    public function devices(): FirewallDevices
    {
        return new FirewallDevices($this->transport, $this->id);
    }
}
