<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Exceptions;

use UnexpectedValueException;

/**
 * A completed sign-in receipt that does not hold the sign-in attempt it started.
 *
 * @deprecated
 */
final class SignInReceiptMalformed extends UnexpectedValueException
{
    public static function withoutAttempt(): self
    {
        return new self('A completed sign-in receipt must hold a sign-in attempt identity.');
    }
}
