<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Exceptions;

use App\Deprecated\Drivers\DriverKey;
use InvalidArgumentException;

/**
 * @deprecated
 */
final class DriverKeyInvalid extends InvalidArgumentException
{
    public static function for(string $text): self
    {
        return new self(sprintf(
            'A driver key is up to %d lowercase letters and digits in words joined by single hyphens, with an optional vendor before one slash; "%s" is not.',
            DriverKey::CHARACTER_LIMIT,
            $text,
        ));
    }
}
