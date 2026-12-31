<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whether the driver of a run compacts its context, and whether the agent works on meanwhile.
 */
enum RunCompaction: string
{
    use ComparesSelf;

    case NotCompacting = 'none';

    /**
     * The agent stands still until the compaction is over.
     */
    case StandsStill = 'stands_still';

    /**
     * The compaction goes on beside the work of the agent.
     */
    case BesideWork = 'beside_work';
}
