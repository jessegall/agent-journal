<?php

declare(strict_types=1);

namespace App\Problems\Enums;

/**
 * What the owner does to one problem: fix it now, fix its type from now on, hide it, or show it again.
 */
enum ProblemRowActionType: string
{
    case Fix = 'fix';
    case AutoFix = 'auto-fix';
    case Ignore = 'ignore';
    case Show = 'show';
}
