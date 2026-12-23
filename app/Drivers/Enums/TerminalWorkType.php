<?php

declare(strict_types=1);

namespace App\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a piece of work asks of the waiter beside a terminal.
 */
enum TerminalWorkType: string
{
    use ComparesSelf;

    /**
     * To start a process.
     */
    case Start = 'start';

    /**
     * To stop a process.
     */
    case Stop = 'stop';

    /**
     * To end a part of a shell line of the agent.
     */
    case SegmentStop = 'segment-stop';
}
