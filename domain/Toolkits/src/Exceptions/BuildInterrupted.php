<?php

declare(strict_types=1);

namespace Domain\Toolkits\Exceptions;

use RuntimeException;

/**
 * Thrown to end a build halfway because its worker has to stop; the build goes back in the queue.
 */
final class BuildInterrupted extends RuntimeException
{
    /**
     * The worker was told to stop.
     */
    public static function byWorker(): self
    {
        return new self('The worker of the build was told to stop.');
    }
}
