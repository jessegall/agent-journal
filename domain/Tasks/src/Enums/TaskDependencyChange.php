<?php

declare(strict_types=1);

namespace Domain\Tasks\Enums;

/**
 * What happened to a wait between two tasks: it was added, removed, or skipped with a reason.
 *
 * @deprecated
 */
enum TaskDependencyChange: string
{
    case Added = 'added';
    case Removed = 'removed';
    case Skipped = 'skipped';
}
