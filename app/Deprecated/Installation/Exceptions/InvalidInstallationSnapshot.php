<?php

declare(strict_types=1);

namespace App\Deprecated\Installation\Exceptions;

use RuntimeException;
use Throwable;

/**
 * The updater's faults.json cannot be trusted as a whole: the journal treats the installation as unavailable.
 *
 * @deprecated
 */
final class InvalidInstallationSnapshot extends RuntimeException
{
    /**
     * Why the snapshot cannot be trusted, with the failure that read it when there was one.
     */
    public static function because(string $reason, Throwable|null $cause = null): self
    {
        return new self("The installation snapshot is invalid: {$reason}.", 0, $cause);
    }
}
