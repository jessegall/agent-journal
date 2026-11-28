<?php

declare(strict_types=1);

namespace App\Problems\Exceptions;

use RuntimeException;

/**
 * The updater's faults.json cannot be trusted as a whole: the journal treats the installation as unavailable.
 */
final class InvalidInstallationSnapshot extends RuntimeException
{
    public static function because(string $reason): self
    {
        return new self("The installation snapshot is invalid: {$reason}.");
    }
}
