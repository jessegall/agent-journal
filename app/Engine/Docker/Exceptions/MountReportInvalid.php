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
}
