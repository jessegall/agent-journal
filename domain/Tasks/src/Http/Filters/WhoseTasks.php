<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whose tasks an agent lists.
 */
enum WhoseTasks: string
{
    use ComparesSelf;
    case Own = 'own';
    case Subagents = 'subagents';
    case Project = 'project';
    case Others = 'others';
}
