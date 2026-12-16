<?php

declare(strict_types=1);

namespace App\Engine\Testing\Exceptions;

use LogicException;

/**
 * Thrown when a test requests the recorded response to a call the recording does not hold.
 */
final class RecordedCallMissing extends LogicException
{
    /**
     * The failure for the docker call no response was recorded for.
     */
    public static function forDocker(string $call): self
    {
        return new self("The recording holds no response to: docker {$call}");
    }
}
