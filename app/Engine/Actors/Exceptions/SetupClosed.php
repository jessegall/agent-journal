<?php

declare(strict_types=1);

namespace App\Engine\Actors\Exceptions;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * The setup refused because the journal has its first user already.
 */
final class SetupClosed extends AccessDeniedHttpException
{
    /**
     * Refuses because the journal has its first user already.
     */
    public static function firstUserExists(): self
    {
        return new self('The journal has its first user already.');
    }
}
