<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Exceptions;

use RuntimeException;

/**
 * @deprecated
 */
final class DriverUnknown extends RuntimeException
{
    public static function forKey(string $key): self
    {
        return new self("No driver has the key {$key}.");
    }
}
