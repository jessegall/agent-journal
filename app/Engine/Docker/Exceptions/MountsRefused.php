<?php

declare(strict_types=1);

namespace App\Engine\Docker\Exceptions;

use RuntimeException;

/**
 * Docker made a container's mounts other than asked, so it was removed before its command ran.
 *
 * @deprecated
 */
final class MountsRefused extends RuntimeException
{
    public static function forContainer(string $name): self
    {
        return new self("The container {$name} did not get exactly the mounts it was given, so it was removed before it started.");
    }
}
