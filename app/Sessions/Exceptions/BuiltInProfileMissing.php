<?php

declare(strict_types=1);

namespace App\Sessions\Exceptions;

use App\Sessions\Support\StartProfileKey;
use InvalidArgumentException;

final class BuiltInProfileMissing extends InvalidArgumentException
{
    public static function forKey(StartProfileKey $key): self
    {
        return new self("No built-in profile has the key {$key}.");
    }
}
