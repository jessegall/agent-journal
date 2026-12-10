<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Exceptions;

use RuntimeException;
use Throwable;

/**
 * @deprecated
 */
final class InstallationUpdateInvalid extends RuntimeException
{
    public static function because(Throwable $cause): self
    {
        return new self('The updater wrote an invalid status.', previous: $cause);
    }
}
