<?php

declare(strict_types=1);

namespace App\Problems\Contracts;

use App\Actors\ActorReference;
use App\Problems\ProblemPreferences;

/**
 * What the owner changes on the problems: one action on one problem, or one action on all of them.
 */
interface ProblemChange
{
    /**
     * Makes the change for the owner.
     */
    public function apply(ProblemPreferences $preferences, ActorReference $owner): void;
}
