<?php

declare(strict_types=1);

namespace Domain\Problems\Enums;

/**
 * What the owner does to one problem: fix it now, fix its type from now on, hide it, or show it again.
 *
 * @deprecated
 */
enum ProblemItemActionType: string
{
    case Ignore = 'ignore';
    case Show = 'show';
}
