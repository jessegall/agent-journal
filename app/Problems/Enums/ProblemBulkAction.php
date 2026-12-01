<?php

declare(strict_types=1);

namespace App\Problems\Enums;

use App\Problems\Contracts\ProblemChange;
use App\Problems\ProblemPreferences;
use App\Support\ActorReference;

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
