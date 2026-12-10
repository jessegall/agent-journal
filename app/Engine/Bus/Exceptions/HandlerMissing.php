<?php

declare(strict_types=1);

namespace App\Engine\Bus\Exceptions;

use LogicException;

/**
 * No registered domain lists a handler for the command.
 */
final class HandlerMissing extends LogicException
{
    /**
     * Fails for a command no domain lists a handler for.
     */
    public static function for(string $command): self
    {
        return new self("No domain lists a handler for {$command}.");
    }
}
