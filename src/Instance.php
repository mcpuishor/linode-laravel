<?php

namespace Mcpuishor\LinodeLaravel;

use Illuminate\Support\LazyCollection;

/**
 * A single Compute Instance.
 *
 * Obtained from Instances::find(), which does not itself call the API.
 */
class Instance extends Item
{
    public function __construct(
        Transport $transport,
        public readonly int $id,
    ) {
        parent::__construct($transport);
    }

    protected function endpoint(): string
    {
        return 'linode/instances/' . $this->id;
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

    /* -----------------------------------------------------------------
     | Power
     | ----------------------------------------------------------------- */

    /**
     * @param int|null $configId Boot into a specific configuration profile.
     */
    public function boot(?int $configId = null): bool
    {
        return $this->action('boot', $configId !== null ? ['config_id' => $configId] : []);
    }

    public function reboot(?int $configId = null): bool
    {
        return $this->action('reboot', $configId !== null ? ['config_id' => $configId] : []);
    }

    public function shutdown(): bool
    {
        return $this->action('shutdown');
    }

    /* -----------------------------------------------------------------
     | Lifecycle
     | ----------------------------------------------------------------- */

    /**
     * @param string $type The target Linode type, e.g. "g6-standard-2".
     * @param array $options allow_auto_disk_resize, migration_type ("warm"|"cold").
     */
    public function resize(string $type, array $options = []): bool
    {
        return $this->action('resize', ['type' => $type] + $options);
    }

    /**
     * Wipe the instance and redeploy an image onto it.
     *
     * @param array $options authorized_keys, authorized_users, booted,
     *                       stackscript_id, metadata, type, and so on.
     */
    public function rebuild(string $image, string $rootPassword, array $options = []): ValueObject
    {
        return ValueObject::fromArray(
            $this->transport->post($this->endpoint() . '/rebuild', [
                'image' => $image,
                'root_pass' => $rootPassword,
            ] + $options)
        );
    }

    /**
     * Boot into rescue mode with the given device mapping.
     */
    public function rescue(array $devices = []): bool
    {
        return $this->action('rescue', $devices ? ['devices' => $devices] : []);
    }

    /**
     * Clone this instance's disks and configs, to a new or existing Linode.
     */
    public function clone(array $data = []): ValueObject
    {
        return ValueObject::fromArray(
            $this->transport->post($this->endpoint() . '/clone', $data)
        );
    }

    /**
     * Move the instance to another region or upgrade its placement.
     */
    public function migrate(array $data = []): bool
    {
        return $this->action('migrate', $data);
    }

    /**
     * Upgrade the instance to its type's newer hardware, where available.
     */
    public function mutate(array $options = []): bool
    {
        return $this->action('mutate', $options);
    }

    public function resetPassword(string $rootPassword): bool
    {
        return $this->action('password', ['root_pass' => $rootPassword]);
    }

    /* -----------------------------------------------------------------
     | Sub-resources
     | ----------------------------------------------------------------- */

    public function backups(): Backups
    {
        return new Backups($this->transport, $this->id);
    }

    public function disks(): Disks
    {
        return new Disks($this->transport, $this->id);
    }

    public function configs(): ConfigProfiles
    {
        return new ConfigProfiles($this->transport, $this->id);
    }

    /* -----------------------------------------------------------------
     | Networking and metrics
     | ----------------------------------------------------------------- */

    /**
     * The full networking picture: IPv4, IPv6, and their assignments.
     */
    public function ips(): ValueObject
    {
        return $this->read('ips');
    }

    public function ip(string $address): ValueObject
    {
        return $this->read('ips/' . $address);
    }

    /**
     * Allocate an additional IPv4 address.
     */
    public function allocateIp(array $data = []): ValueObject
    {
        return ValueObject::fromArray(
            $this->transport->post($this->endpoint() . '/ips', $data)
        );
    }

    /**
     * Set the reverse DNS entry for one of this instance's addresses.
     */
    public function updateIp(string $address, array $data): ValueObject
    {
        return ValueObject::fromArray(
            $this->transport->put($this->endpoint() . '/ips/' . $address, $data)
        );
    }

    public function deleteIp(string $address): bool
    {
        return $this->transport->delete($this->endpoint() . '/ips/' . $address) === [];
    }

    /**
     * @return LazyCollection<int, ValueObject>
     */
    public function firewalls(): LazyCollection
    {
        return $this->paginate($this->endpoint() . '/firewalls');
    }

    /**
     * @return LazyCollection<int, ValueObject>
     */
    public function nodeBalancers(): LazyCollection
    {
        return $this->paginate($this->endpoint() . '/nodebalancers');
    }

    /**
     * @return LazyCollection<int, ValueObject>
     */
    public function volumes(): LazyCollection
    {
        return $this->paginate($this->endpoint() . '/volumes');
    }

    /**
     * CPU, IO and network statistics.
     *
     * Omit both arguments for the last 24 hours, or pass a year and month
     * for that month's archived figures.
     */
    public function stats(?int $year = null, ?int $month = null): ValueObject
    {
        return $this->read($this->periodPath('stats', $year, $month));
    }

    /**
     * Network transfer totals, for this month or an archived one.
     */
    public function transfer(?int $year = null, ?int $month = null): ValueObject
    {
        return $this->read($this->periodPath('transfer', $year, $month));
    }

    private function periodPath(string $path, ?int $year, ?int $month): string
    {
        return $year !== null && $month !== null
            ? sprintf('%s/%d/%02d', $path, $year, $month)
            : $path;
    }
}
