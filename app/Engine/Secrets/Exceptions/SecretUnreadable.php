<?php

declare(strict_types=1);

namespace App\Engine\Secrets\Exceptions;

use RuntimeException;

/**
 * Thrown when a reference names no secret, or one that does not open for the owner asking.
 */
final class SecretUnreadable extends RuntimeException
{
    /**
     * The refusal for a reference that cannot be opened.
     */
    public static function at(string $reference): self
    {
        return new self("The secret {$reference} cannot be read.");
    }
}
