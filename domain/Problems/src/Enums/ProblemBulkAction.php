<?php

declare(strict_types=1);

namespace Domain\Problems\Enums;

use App\Actors\ActorReference;
use Domain\Problems\Contracts\ProblemChange;
use Domain\Problems\Support\ProblemPreferenceSet;

/**
 * What the owner does to every problem at once: show all hidden ones again.
 */
enum ProblemBulkAction: string implements ProblemChange
{
    case ShowAll = 'show-all';

    public function apply(ProblemPreferenceSet $preferences, ActorReference $owner): void
    {
        match ($this) {
            self::ShowAll => $preferences->showAll($owner),
        };
    }
}
