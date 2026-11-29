<?php

declare(strict_types=1);

namespace App\Events\Problems;

use App\Problems\Contracts\ProblemTransitionEvent;
use App\Problems\Enums\ProblemTransitionType;
use App\Problems\Values\ProblemTransition;
use App\Support\ActorReference;

/**
 * An owner ignored a problem, showed one again, or wrote an auto-fix rule.
 */
final readonly class ProblemPreferencesChanged implements ProblemTransitionEvent
{
    public function __construct(
        public ActorReference $owner,
    ) {}

    /**
     * A change of preferences names no problem and announces nothing.
     */
    public function transition(): ProblemTransition
    {
        return new ProblemTransition(null, ProblemTransitionType::Preferences, '');
    }
}
