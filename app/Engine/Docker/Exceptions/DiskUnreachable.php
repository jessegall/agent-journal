<?php

declare(strict_types=1);

namespace App\Engine\Docker\Exceptions;

use RuntimeException;

/**
 * The agents' Docker could not measure the disk of a folder or a volume.
 */
final class DiskUnreachable extends RuntimeException
{
    /**
     * The failure for the folder or volume of that name.
     */
    public static function of(string $source): self
    {
        return new self("The agents' Docker could not measure {$source}.");
    }
}
