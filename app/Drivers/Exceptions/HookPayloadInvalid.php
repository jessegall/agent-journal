<?php

declare(strict_types=1);

namespace App\Drivers\Exceptions;

use LogicException;

/**
 * A program sent a hook payload the journal cannot answer.
 */
final class HookPayloadInvalid extends LogicException
{
    /**
     * Refuses a payload that names no hook event.
     */
    public static function withoutEvent(): self
    {
        return new self('The hook payload names no event.');
    }
}
