<?php

declare(strict_types=1);

namespace App\Bus\Contracts;

use App\Bus\Exceptions\CommittedFactListenerFailed;

/**
 * What follows the report of a listener that failed on a committed fact, such as a retry of the work it continued.
 */
interface FailedListenerFollowUp
{
    /** Follows up one reported failure; a failure it has nothing to do for is left as reported. */
    public function follow(CommittedFactListenerFailed $failure): void;
}
