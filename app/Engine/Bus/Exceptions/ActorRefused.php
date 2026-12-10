<?php

declare(strict_types=1);

namespace App\Engine\Bus\Exceptions;

use RuntimeException;

/**
 * The command's actor is not of the kind the command takes.
 */
final class ActorRefused extends RuntimeException
{
    /**
     * Refuses a command run by an actor of the wrong kind.
     */
    public static function notOfKind(string $command, string $kind): self
    {
        return new self("{$command} is run only by an actor of the kind {$kind}.");
    }
}
