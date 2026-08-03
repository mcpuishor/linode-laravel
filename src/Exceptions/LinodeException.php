<?php

namespace Mcpuishor\LinodeLaravel\Exceptions;

use Exception;

/**
 * Base class for every exception thrown by this package.
 *
 * Catching this type catches all package failures, regardless of cause.
 */
abstract class LinodeException extends Exception
{
}
