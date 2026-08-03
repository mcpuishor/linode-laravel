<?php

namespace Mcpuishor\LinodeLaravel;

/**
 * Backups for one Compute Instance.
 *
 * This endpoint is not paginated: it answers with an object holding the
 * automatic backups, the current snapshot, and the in-progress one.
 */
class Backups extends Item
{
    public function __construct(
        Transport $transport,
        protected readonly int $linodeId,
    ) {
        parent::__construct($transport);
    }

    protected function endpoint(): string
    {
        return 'linode/instances/' . $this->linodeId . '/backups';
    }

    /**
     * Every backup for the instance, grouped by kind.
     */
    public function all(): ValueObject
    {
        return $this->get();
    }

    public function find(int $backupId): ValueObject
    {
        return $this->read((string) $backupId);
    }

    /**
     * Take a manual snapshot, replacing any existing one.
     */
    public function snapshot(string $label): ValueObject
    {
        return ValueObject::fromArray(
            $this->transport->post($this->endpoint(), ['label' => $label])
        );
    }

    public function enable(): bool
    {
        return $this->action('enable');
    }

    public function cancel(): bool
    {
        return $this->action('cancel');
    }

    /**
     * Restore a backup onto a Linode.
     *
     * @param int|null $toLinodeId Target instance; defaults to the one that owns the backup.
     * @param bool $overwrite Remove the target's disks and configs first.
     */
    public function restore(int $backupId, ?int $toLinodeId = null, bool $overwrite = false): bool
    {
        return $this->action($backupId . '/restore', [
            'linode_id' => $toLinodeId ?? $this->linodeId,
            'overwrite' => $overwrite,
        ]);
    }
}
