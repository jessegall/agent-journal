<?php

declare(strict_types=1);

namespace App\Problems\Contracts;

use App\Events\Problems\ProblemEvent;
use App\Problems\Values\ProblemTransition;

/**
 * A committed change of a problem occurrence or of an owner's problem preferences: a listener typed on it receives
 * them all, and each names the console transition it is.
 */
interface ProblemTransitionEvent extends ProblemEvent
{
    /**
     * The change of the problem this event reports.
     */
    public function transition(): ProblemTransition;
}
