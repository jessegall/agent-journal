<?php

declare(strict_types=1);

namespace App\Deprecated\States\Exceptions;

use UnexpectedValueException;

/**
 * @deprecated
 */
final class StateSchemaUnknown extends UnexpectedValueException
{
    public static function for(string $frame, int $version): self
    {
        return new self("{$frame}; this type reads version {$version}.");
    }
}
