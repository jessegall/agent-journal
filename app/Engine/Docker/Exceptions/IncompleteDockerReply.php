<?php

declare(strict_types=1);

namespace App\Engine\Docker\Exceptions;

use RuntimeException;

/**
 * Thrown when Docker answered without what the journal needs to know how work ended, such as a wait without an exit
 * code; the work counts as interrupted, never as having succeeded.
 */
final class IncompleteDockerReply extends RuntimeException
{
    /**
     * Fails for a wait whose answer holds no exit code or holds an error.
     */
    public static function waiting(string $containerId): self
    {
        return new self("Docker's wait for the container {$containerId} gave no exit code.");
    }

    /**
     * Fails for an archive of files that ends too soon or holds more than can be read.
     */
    public static function archive(): self
    {
        return new self("Docker's archive of an image's files is not complete.");
    }
}
