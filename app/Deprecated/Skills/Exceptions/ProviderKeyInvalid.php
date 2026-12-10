<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Exceptions;

use InvalidArgumentException;

/**
 * @deprecated
 */
final class ProviderKeyInvalid extends InvalidArgumentException
{
    public static function for(string $text): self
    {
        return new self(
            sprintf(
                'A provider key is 1 to 64 lowercase letters and digits in words joined by single hyphens; "%s" is not.',
                $text,
            ),
        );
    }
}
