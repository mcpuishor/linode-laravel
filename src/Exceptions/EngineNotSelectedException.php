<?php

namespace Mcpuishor\LinodeLaravel\Exceptions;

/**
 * Thrown when a managed-database operation is attempted before an engine
 * has been selected via mysql() or postgresql().
 */
class EngineNotSelectedException extends LinodeException
{
    public static function make(): self
    {
        return new self(
            'No database engine selected. Call mysql() or postgresql() before performing this operation.'
        );
    }
}
