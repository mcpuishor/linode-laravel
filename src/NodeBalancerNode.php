<?php

namespace Mcpuishor\LinodeLaravel;

/**
 * One backend in a NodeBalancer config's pool.
 *
 * `mode` is what you asked for; `status` is what the balancer observes.
 * Setting a backend to drain returns at once, and it becoming DOWN is not
 * instant — in-flight requests live in that gap.
 */
class NodeBalancerNode extends Item
{
    public const MODE_ACCEPT = 'accept';

    public const MODE_REJECT = 'reject';

    public const MODE_DRAIN = 'drain';

    public const MODE_BACKUP = 'backup';

    public const STATUS_UP = 'UP';

    public const STATUS_DOWN = 'DOWN';

    public const STATUS_UNKNOWN = 'unknown';

    public function __construct(
        Transport $transport,
        public readonly int $nodeBalancerId,
        public readonly int $configId,
        public readonly int $id,
    ) {
        parent::__construct($transport);
    }

    protected function endpoint(): string
    {
        return 'nodebalancers/' . $this->nodeBalancerId . '/configs/' . $this->configId . '/nodes/' . $this->id;
    }

    /**
     * @param array $data label, address, weight, mode.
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

    /**
     * Change how the balancer treats this backend.
     *
     * @param string $mode One of the MODE_* constants.
     */
    public function setMode(string $mode): ValueObject
    {
        return $this->update(['mode' => $mode]);
    }

    /**
     * Stop sending NEW requests to this backend. In-flight ones finish.
     */
    public function drain(): ValueObject
    {
        return $this->setMode(self::MODE_DRAIN);
    }

    /**
     * Put the backend (back) into rotation.
     */
    public function accept(): ValueObject
    {
        return $this->setMode(self::MODE_ACCEPT);
    }

    /**
     * Refuse all requests to this backend, including in-flight ones.
     */
    public function reject(): ValueObject
    {
        return $this->setMode(self::MODE_REJECT);
    }

    /**
     * Only send requests here when every accepting backend is down.
     */
    public function backup(): ValueObject
    {
        return $this->setMode(self::MODE_BACKUP);
    }

    /**
     * What the balancer observes: UP, DOWN, or unknown.
     *
     * `unknown` covers a backend the API reports with any other status; it
     * is never silently mapped to a safe-looking value.
     */
    public function status(): string
    {
        $status = (string) $this->get()->get('status', '');

        return in_array($status, [self::STATUS_UP, self::STATUS_DOWN], true)
            ? $status
            : self::STATUS_UNKNOWN;
    }
}
