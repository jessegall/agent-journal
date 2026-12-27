<?php

declare(strict_types=1);

namespace App\Engine\Records\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The owners an agent looks for records of, by the same words in every list and in the search.
 */
enum OwnerGroup: string
{
    use ComparesSelf;

    case Mine = 'mine';
    case StartedAgents = 'subagents';
    case Project = 'project';
    case Other = 'other';
    case All = 'all';

    /**
     * The words for records that stand in no project.
     */
    public const array WITHOUT_PROJECT = [self::Mine, self::StartedAgents, self::Other, self::All];
}
