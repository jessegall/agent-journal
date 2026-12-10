<?php

declare(strict_types=1);

namespace App\Engine\Docker\Exceptions;

use RuntimeException;

/**
 * @deprecated
 */
final class MountReportInvalid extends RuntimeException
{
    public static function field(string $name): self
    {
        return new self("A mount reported by Docker is missing {$name}.");
    }
}
