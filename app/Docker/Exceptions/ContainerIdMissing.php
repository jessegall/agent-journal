<?php

declare(strict_types=1);

namespace App\Docker\Exceptions;

use RuntimeException;

final class ContainerIdMissing extends RuntimeException
{
    public static function forContainer(string $name): self
    {
        return new self("Docker returned no ID for container {$name}.");
    }
}
