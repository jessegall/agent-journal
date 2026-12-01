<?php

declare(strict_types=1);

namespace App\Problems\Contracts;

use App\Problems\ProblemPreferences;
use App\Problems\ProblemRepairs;
use App\Support\ActorReference;
use Generator;

/**
 * What the owner changes on the problems: one action on one problem, or one action on all of them.
 */
interface ProblemChange
{
    /**
     * Makes the change for the owner under the request's key, yielding the child commands it needs.
     */
    public function apply(
        ProblemRepairs $repairs,
        ProblemPreferences $preferences,
        ActorReference $owner,
        string $key,
    ): Generator;
}
