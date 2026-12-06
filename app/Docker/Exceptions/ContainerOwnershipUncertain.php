<?php

declare(strict_types=1);

namespace App\Docker\Exceptions;

use RuntimeException;

final class ContainerOwnershipUncertain extends RuntimeException
{
    public static function found(string $containerId): self
    {
        return new self("Docker container {$containerId} needs an ownership check before removal.");
    }
}
