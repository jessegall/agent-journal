<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How taking the files of a commit out of a project ended.
 */
enum CommitExportOutcome: string
{
    use ComparesSelf;

    case Exported = 'exported';
    case MissingCommit = 'missing';
    case UnsafePath = 'unsafe';
    case TooLarge = 'too-large';
}
