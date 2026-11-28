<?php

declare(strict_types=1);

namespace App\Problems\Enums;

/**
 * What the owner does to every problem at once: fix all that the journal can fix, or show all hidden ones again.
 */
enum ProblemBulkAction: string
{
    case FixAll = 'fix-all';
    case ShowAll = 'show-all';
}
