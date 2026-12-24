<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How a tunnel is.
 */
enum TunnelStatus: string
{
    use ComparesSelf;

    /**
     * It was requested, and its program has not answered yet.
     */
    case Starting = 'starting';

    case Open = 'open';

    /**
     * The service does not take the key.
     */
    case Refused = 'refused';

    /**
     * It broke off; its program tries again.
     */
    case Stopped = 'stopped';
}
