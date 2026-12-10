<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Exceptions;

use RuntimeException;

/**
 * A change to a run of a setup that cannot be made as asked.
 *
 * @deprecated
 */
final class SetupRefused extends RuntimeException
{
    public static function changedMeanwhile(): self
    {
        return new self('This setup changed in the meantime: reload it and try again.');
    }

    public static function notOpen(): self
    {
        return new self('This setup is not open: start or restart it first.');
    }

    public static function finishUnavailable(): self
    {
        return new self('This setup can only be finished from its last step.');
    }

    public static function nothingAwaited(): self
    {
        return new self('This step of the setup waits on nothing: start its request first.');
    }

    public static function unknownOutcome(string $outcome): self
    {
        return new self("This step has no outcome named {$outcome}.");
    }

    public static function unknownChoice(string $choice): self
    {
        return new self("This step offers no choice named {$choice}.");
    }
}
