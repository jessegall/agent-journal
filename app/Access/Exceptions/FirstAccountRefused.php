<?php

declare(strict_types=1);

namespace App\Access\Exceptions;

use RuntimeException;

/**
 * Setup cannot make the first account: the journal has one already, so the person signs in instead.
 */
final class FirstAccountRefused extends RuntimeException
{
    /**
     * The note the sign-in page shows a person who opened setup once an account exists.
     */
    public const string SIGN_IN_NOTE = 'This journal already has an account. Sign in to continue.';

    /**
     * The flash key the sign-in page reads the note from.
     */
    public const string NOTE_FLASH_KEY = 'signInNote';

    public static function accountExists(): self
    {
        return new self('This journal already has an account, so setup makes no other.');
    }
}
