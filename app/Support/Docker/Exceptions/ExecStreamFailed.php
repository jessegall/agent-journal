<?php

declare(strict_types=1);

namespace App\Support\Docker\Exceptions;

use RuntimeException;

/**
 * The attached output of a command run inside a container could not be opened.
 */
final class ExecStreamFailed extends RuntimeException
{
    public static function unreachable(string $socket, string $reason): self
    {
        return new self("The Docker socket {$socket} could not be reached: {$reason}");
    }

    public static function lost(string $execId): self
    {
        return new self("The output of run {$execId} broke off before Docker closed it.");
    }

    public static function refused(string $execId, string $answer): self
    {
        return new self("Docker refused to attach to run {$execId}: {$answer}");
    }
}
