<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Exceptions;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * @deprecated
 */
final class JournalAccessRefused extends AccessDeniedHttpException
{
    public static function forUser(): self
    {
        return new self('This account may not use the journal.');
    }
}
