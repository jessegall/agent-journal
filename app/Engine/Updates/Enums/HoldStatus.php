<?php

declare(strict_types=1);

namespace App\Engine\Updates\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whether the journal can serve a request now.
 */
enum HoldStatus: string
{
    use ComparesSelf;

    case Open = 'open';

    /**
     * An update holds the journal.
     */
    case Held = 'held';

    /**
     * Redis, which keeps the sessions, does not answer, such as while it restarts.
     */
    case WithoutRedis = 'without_redis';
}
