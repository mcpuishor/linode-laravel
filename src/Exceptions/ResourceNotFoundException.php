<?php

namespace Mcpuishor\LinodeLaravel\Exceptions;

/**
 * Thrown when the API returns a successful but empty body for a resource
 * that was expected to exist.
 */
class ResourceNotFoundException extends LinodeException
{
    public static function for(string $resource, int|string $id): self
    {
        return new self(sprintf('%s [%s] was not found.', $resource, $id));
    }
}
