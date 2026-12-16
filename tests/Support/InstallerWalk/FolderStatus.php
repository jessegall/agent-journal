<?php

declare(strict_types=1);

namespace Tests\Support\InstallerWalk;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a folder a person may choose for the journal holds.
 */
enum FolderStatus: string
{
    use ComparesSelf;

    case Absent = 'absent';
    case Finished = 'finished';
    case Unfinished = 'unfinished';
    case Other = 'other';
}
