<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What an agent reads with the overview tool: what it has to know to go on, or how to work with the journal.
 */
enum OverviewPart: string
{
    use ComparesSelf;

    case Overview = 'overview';
    case Journal = 'journal';
}
