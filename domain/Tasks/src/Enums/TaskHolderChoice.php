<?php

declare(strict_types=1);

namespace Domain\Tasks\Enums;

/**
 * Which tasks a list keeps by who holds them: any task, the tasks nobody holds, or the tasks the caller holds.
 *
 * @deprecated
 */
enum TaskHolderChoice: string
{
    case Any = 'any';
    case Unassigned = 'unassigned';
    case Caller = 'mine';
}
