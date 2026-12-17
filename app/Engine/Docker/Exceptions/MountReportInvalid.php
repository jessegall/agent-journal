<?php

declare(strict_types=1);

namespace App\Engine\Docker\Exceptions;

use RuntimeException;

final class MountReportInvalid extends RuntimeException
{
    /**
     * Fails for a mount Docker reported without a field.
     */
    public static function field(string $name): self
    {
        return new self("A mount reported by Docker is missing {$name}.");
    }

    /**
     * Fails for a target Docker reports twice, or configured twice, so its mount cannot be told apart.
     */
    public static function ambiguousTarget(string $target): self
    {
        return new self("Docker reports more than one mount at {$target}.");
    }
}
