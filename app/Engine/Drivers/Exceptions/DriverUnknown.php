<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

use InvalidArgumentException;

/**
 * A driver key no driver is listed under.
 */
final class DriverUnknown extends InvalidArgumentException
{
    /**
     * Fails for a key no driver is listed under.
     */
    public static function for(string $key): self
    {
        return new self("No driver is listed under \"{$key}\".");
    }
}
