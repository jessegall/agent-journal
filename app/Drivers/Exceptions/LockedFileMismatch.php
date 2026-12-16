<?php

declare(strict_types=1);

namespace App\Drivers\Exceptions;

use RuntimeException;

/**
 * Thrown when a downloaded file does not have the digest its lock names, so an agent image is never built from it.
 */
final class LockedFileMismatch extends RuntimeException
{
    /**
     * Fails for the file downloaded from the address.
     */
    public static function of(string $url): self
    {
        return new self("The file downloaded from {$url} does not match its lock.");
    }
}
