<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Exceptions;

use RuntimeException;

/**
 * Thrown when an image build lost the lock of its key before it could publish, so what it built is never published.
 */
final class ProgramImageInterrupted extends RuntimeException
{
    /**
     * Fails for the image of the key.
     */
    public static function lockLost(string $key): self
    {
        return new self("The build of image {$key} lost its lock and publishes nothing.");
    }

    /**
     * Fails when the cache store gives locks that cannot say whether this process still holds them.
     */
    public static function lockUnverifiable(string $name): self
    {
        return new self("The lock {$name} cannot say who holds it, so no image is built under it.");
    }
}
