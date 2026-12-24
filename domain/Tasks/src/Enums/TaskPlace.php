<?php

declare(strict_types=1);

namespace Domain\Tasks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whether a task belongs to a project.
 */
enum TaskPlace: string
{
    use ComparesSelf;
    case Project = 'project';
    /**
     * Outside every project on purpose.
     */
    case Outside = 'outside';
    /**
     * Nobody chose yet, for a task from before tasks had a project.
     */
    case Unknown = 'unknown';
}
