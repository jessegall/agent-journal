<?php

declare(strict_types=1);

namespace Domain\Reporting\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Drivers\DriverKey;
use RuntimeException;

/**
 * The reporter cannot start: it is switched off, or its provider has no signed-in account.
 *
 * @deprecated
 */
final class ReporterUnavailable extends RuntimeException implements CommandRefusal
{
    public static function off(): self
    {
        return new self('Update reports are switched off.');
    }

    public static function noAccount(DriverKey $provider): self
    {
        return new self("The reporter has no signed-in account on {$provider} to start on.");
    }
}
