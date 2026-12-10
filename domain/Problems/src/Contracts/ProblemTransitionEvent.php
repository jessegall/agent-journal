<?php

declare(strict_types=1);

namespace Domain\Problems\Contracts;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Problems\Dtos\ProblemTransition;
use Domain\Problems\Events\ProblemEvent;

/**
 * A committed change of a problem occurrence or of an owner's problem preferences: a listener typed on it receives
 * them all, and each names the console transition it is.
 *
 * @deprecated
 */
interface ProblemTransitionEvent extends ClientUpdate, ListSubjectFact, ProblemEvent
{
    /**
     * The change of the problem this event reports.
     */
    public function transition(): ProblemTransition;
}
