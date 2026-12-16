<?php

declare(strict_types=1);

namespace Domain\Toolkits\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where the check of a release archive is.
 */
enum ArchiveStatus: string
{
    use ComparesSelf;

    case Checking = 'checking';
    case Checked = 'checked';
    case Refused = 'refused';
    case Saved = 'saved';
}
