<?php

declare(strict_types=1);

namespace App\Drivers\Claude\Exceptions;

use LogicException;

/**
 * Thrown when a tool hook has context to show and no output to put it in.
 */
final class HookOutputMissing extends LogicException
{
    /**
     * The reply of a tool hook holds no output.
     */
    public static function forContext(): self
    {
        return new self('A tool hook with context must have output.');
    }
}
