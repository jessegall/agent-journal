<?php

declare(strict_types=1);

namespace App\Problems\Enums;

use App\Problems\Contracts\ProblemChange;
use App\Problems\ProblemPreferences;
use App\Problems\ProblemRepairs;
use App\Support\ActorReference;

/**
 * What the owner does to every problem at once: fix all that the journal can fix, or show all hidden ones again.
 */
enum ProblemBulkAction: string implements ProblemChange
{
    case FixAll = 'fix-all';
    case ShowAll = 'show-all';

    public function apply(ProblemRepairs $repairs, ProblemPreferences $preferences, ActorReference $owner, string $key): void
    {
        match ($this) {
            self::FixAll => $repairs->queueAll($owner, $key),
            self::ShowAll => $preferences->showAll($owner),
        };
    }
}
