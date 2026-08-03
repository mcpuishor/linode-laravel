<?php

namespace Mcpuishor\LinodeLaravel;

/**
 * The managed-database engines Linode exposes as distinct API paths.
 *
 * The case values are the path segments used by the API, e.g.
 * databases/mysql/instances.
 */
enum DatabaseEngine: string
{
    case MySQL = 'mysql';
    case PostgreSQL = 'postgresql';

    /**
     * The instances endpoint for this engine.
     */
    public function endpoint(): string
    {
        return 'databases/' . $this->value . '/instances';
    }

    /**
     * The advanced-configuration-parameters endpoint for this engine.
     */
    public function configEndpoint(): string
    {
        return 'databases/' . $this->value . '/config';
    }
}
