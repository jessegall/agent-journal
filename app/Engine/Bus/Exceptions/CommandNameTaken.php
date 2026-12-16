<?php

declare(strict_types=1);

namespace App\Engine\Bus\Exceptions;

use LogicException;

/**
 * Two registered commands share a short class name, so a page action could not pick between them.
 */
final class CommandNameTaken extends LogicException
{
    /**
     * Fails for the second command that takes a short name the first one has.
     */
    public static function for(string $name, string $first, string $second): self
    {
        return new self("The commands {$first} and {$second} share the name {$name}: rename one.");
    }
}
