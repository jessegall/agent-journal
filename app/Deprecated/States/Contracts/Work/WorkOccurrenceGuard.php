<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts\Work;

use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Engine\References\Exceptions\WorkOccurrenceStale;
use App\Deprecated\Support\References\WorkOccurrence;

/**
 * What the owner of a ticking state type answers for the work behind its frames: whether one occurrence is still live,
 * checked under the subject's row lock so a finish cannot slip in before the command that relies on it commits.
 *
 * @deprecated
 */
interface WorkOccurrenceGuard
{
    /**
     * Takes the subject's row lock, or its root's, held to the end of the transaction, and refuses an occurrence that
     * is over; the target is the stack whose frame ticks.
     *
     * @throws WorkOccurrenceStale
     */
    public function lockAndRequireLive(WorkOccurrence $occurrence, StackTarget $target): void;
}
