<?php

declare(strict_types=1);

namespace Domain\Problems\Contracts;

use App\Actors\ActorReference;
use Domain\Problems\Support\ProblemPreferenceSet;

/**
 * What the owner changes on the problems: one action on one problem, or one action on all of them.
 */
interface ProblemChange
{
    /**
     * Makes the change for the owner.
     */
    public function apply(ProblemPreferenceSet $preferences, ActorReference $owner): void;
}
