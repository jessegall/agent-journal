<?php

declare(strict_types=1);

namespace App\Profiles\Exceptions;

use App\Profiles\ProfileKey;
use InvalidArgumentException;

final class BuiltInProfileMissing extends InvalidArgumentException
{
    public static function forKey(ProfileKey $key): self
    {
        return new self("No built-in profile has the key {$key}.");
    }
}
