<?php

declare(strict_types=1);

namespace App\Sessions\Exceptions;

use App\Sessions\Support\StartProfileKey;
use RuntimeException;

/**
 * @deprecated
 */
final class ProfileRetired extends RuntimeException
{
    public static function for(StartProfileKey $key): self
    {
        return new self("The profile {$key} is retired: activate it again or choose a current profile.");
    }
}
