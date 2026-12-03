<?php

declare(strict_types=1);

namespace App\Problems\Enums;

use App\Actors\ActorReference;
use App\Problems\Contracts\ProblemChange;
use App\Problems\ProblemPreferences;

/**
 * What the owner does to every problem at once: show all hidden ones again.
 */
enum ProblemBulkAction: string implements ProblemChange
{
    case ShowAll = 'show-all';

    public function apply(ProblemPreferences $preferences, ActorReference $owner): void
    {
        match ($this) {
            self::ShowAll => $preferences->showAll($owner),
        };
    }
}
