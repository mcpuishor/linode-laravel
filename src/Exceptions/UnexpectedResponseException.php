<?php

namespace Mcpuishor\LinodeLaravel\Exceptions;

/**
 * Thrown when the API reports success but returns a body the package
 * cannot make sense of — for example an empty payload where a created
 * or updated resource was expected.
 */
class UnexpectedResponseException extends LinodeException
{
    public static function for(string $operation): self
    {
        return new self(sprintf('The Linode API returned an unexpected empty response for: %s.', $operation));
    }
}
