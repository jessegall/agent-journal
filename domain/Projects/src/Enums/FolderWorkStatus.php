<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How far a command of an agent is in a folder on the user's machine.
 */
enum FolderWorkStatus: string
{
    use ComparesSelf;

    /**
     * It waits for the machine to take it.
     */
    case Waiting = 'waiting';

    /**
     * The machine took it.
     */
    case Running = 'running';

    /**
     * The machine sent how it ended.
     */
    case Ended = 'ended';

    /**
     * The machine went away before it took the command, which never runs any more.
     */
    case NotRun = 'not_run';

    /**
     * The machine went away while the command ran, so what it did is unknown.
     */
    case Unknown = 'unknown';
}
