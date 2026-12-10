<?php

declare(strict_types=1);

namespace Domain\Problems\Contracts;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Problems\Dtos\ProblemTransition;
use Domain\Problems\Events\ProblemEvent;
use Domain\Problems\ProblemEntity;

/**
 * A committed change of a problem occurrence or of an owner's problem preferences: a listener typed on it receives
 * them all, and each names the console transition it is.
 */
interface ProblemTransitionEvent extends ClientUpdate, ListSubjectFact, ProblemEntity, ProblemEvent
{
    /**
     * The change of the problem this event reports.
     */
    public function transition(): ProblemTransition;
}
