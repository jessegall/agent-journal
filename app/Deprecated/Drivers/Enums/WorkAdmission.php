<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Enums;

/**
 * How work for a session of a driver is admitted: the journal runs it, or it is held for the session's own terminal.
 *
 * @deprecated
 */
enum WorkAdmission: string
{
    case RunByJournal = 'run_by_journal';
    case HeldForTerminal = 'held_for_terminal';
}
