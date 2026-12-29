<?php

declare(strict_types=1);

namespace App\Engine\Git\Enums;

/**
 * What a link to a repository points at beside the repository itself.
 */
enum RevisionType: string
{
    case Branch = 'branch';
    case Tag = 'tag';
    case Commit = 'commit';
}
