<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Exceptions;

use RuntimeException;

/**
 * A watched command's start did not name the process group it leads, so the command may never have started.
 *
 * @deprecated
 */
final class WatchedStartFailed extends RuntimeException
{
    public static function malformed(string $line): self
    {
        return new self('The start printed '.json_encode($line).' where the id of its process group belongs.');
    }

    public static function silent(): self
    {
        return new self('The start ended before it printed the id of its process group.');
    }
}
