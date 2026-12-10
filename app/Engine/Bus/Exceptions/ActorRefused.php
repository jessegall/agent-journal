<?php

declare(strict_types=1);

namespace App\Engine\Bus\Exceptions;

use RuntimeException;

/**
 * The command's actor is not of the type the command takes.
 */
final class ActorRefused extends RuntimeException
{
    /**
     * Refuses a command run by an actor of the wrong type.
     */
    public static function notOfType(string $command, string $type): self
    {
        return new self("{$command} is run only by an actor of the type {$type}.");
    }
}
