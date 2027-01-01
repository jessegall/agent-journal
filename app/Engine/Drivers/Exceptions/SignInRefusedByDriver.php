<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

use RuntimeException;

/**
 * A driver whose provider refused the sign-in before the turn began.
 */
final class SignInRefusedByDriver extends RuntimeException
{
    /**
     * @param  string  $words  why, as the driver said it
     */
    public function __construct(public readonly string $words)
    {
        parent::__construct('The provider refused the sign-in.');
    }
}
