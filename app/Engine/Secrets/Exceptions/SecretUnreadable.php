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
     * The refusal for a reference that cannot be opened, which does not say which one.
     */
    public static function refused(): self
    {
        return new self('The secret cannot be read.');
    }
}
