<?php

declare(strict_types=1);

namespace App\Engine\Records\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whose records an agent looks for, by the same words in every list and in the search.
 */
enum Whose: string
{
    use ComparesSelf;

    case Own = 'own';
    case StartedAgents = 'subagents';
    case Project = 'project';
    case Others = 'others';
    case All = 'all';

    /**
     * The words for records that stand in no project.
     */
    public const array WITHOUT_PROJECT = [self::Own, self::StartedAgents, self::Others, self::All];
}
