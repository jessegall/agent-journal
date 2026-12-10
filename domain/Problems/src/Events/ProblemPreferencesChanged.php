<?php

declare(strict_types=1);

namespace Domain\Problems\Events;

use App\Actors\ActorReference;
use Domain\Problems\Concerns\ChangesProblemList;
use Domain\Problems\Contracts\ProblemTransitionEvent;
use Domain\Problems\Dtos\ProblemTransition;
use Domain\Problems\Enums\ProblemTransitionType;

/**
 * An owner ignored a problem, showed one again, or wrote an auto-fix rule.
 *
 * @deprecated
 */
final readonly class ProblemPreferencesChanged implements ProblemTransitionEvent
{
    use ChangesProblemList;

    public function __construct(
        public ActorReference $owner,
    ) {}

    /**
     * A change of preferences names no problem and announces nothing.
     */
    public function transition(): ProblemTransition
    {
        return new ProblemTransition(null, ProblemTransitionType::Preferences);
    }
}
