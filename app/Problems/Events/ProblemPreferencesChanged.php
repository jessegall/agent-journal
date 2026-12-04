<?php

declare(strict_types=1);

namespace App\Problems\Events;

use App\Actors\ActorReference;
use App\Bus\Results\DefersUntilCommit;
use App\Problems\Contracts\ProblemTransitionEvent;
use App\Problems\Dtos\ProblemTransition;
use App\Problems\Enums\ProblemTransitionType;

/**
 * An owner ignored a problem, showed one again, or wrote an auto-fix rule.
 */
final readonly class ProblemPreferencesChanged implements ProblemTransitionEvent
{
    use DefersUntilCommit;

    public function __construct(
        public ActorReference $owner,
    ) {}

    /**
     * A change of preferences names no problem and announces nothing.
     */
    public function transition(): ProblemTransition
    {
        return new ProblemTransition(null, ProblemTransitionType::Preferences, null);
    }
}
