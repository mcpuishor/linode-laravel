<?php

namespace Mcpuishor\LinodeLaravel\Exceptions;

use Throwable;

/**
 * Thrown when no response came back at all: DNS failure, refused connection,
 * TLS error, or a timeout.
 *
 * Distinct from LinodeApiException on purpose. An error response is Linode
 * saying no; this is Linode not saying anything, and a caller deciding
 * whether a machine is safe to remove must not read the two the same way.
 */
class LinodeConnectionException extends LinodeException
{
    public static function wrap(Throwable $previous): self
    {
        return new self('Could not reach the Linode API: ' . $previous->getMessage(), 0, $previous);
    }
}
