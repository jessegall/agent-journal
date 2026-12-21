<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Filters;

/**
 * Whose tasks an agent lists.
 */
enum WhoseTasks: string
{
    case Own = 'own';
    case Subagents = 'subagents';
    case Project = 'project';
    case Others = 'others';
}
