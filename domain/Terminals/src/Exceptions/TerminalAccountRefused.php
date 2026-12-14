<?php

declare(strict_types=1);

namespace Domain\Terminals\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * Thrown when the account chosen for a terminal chat is not one the user may run its program on.
 */
final class TerminalAccountRefused
{
    /**
     * The refusal of an account of another user or of another program, on the account field.
     */
    public static function notUsable(): ValidationException
    {
        return ValidationException::withMessages(['account' => __('terminals.menus.start.account_not_usable')]);
    }
}
