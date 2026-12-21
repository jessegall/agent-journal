<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;

/**
 * A subagent the waiter beside its parent's terminal starts without a window: the values the launcher starts a chat with.
 */
final class TerminalSubagentStartData extends JournalData
{
    /**
     * @param  string  $session  the run its hooks and tools report to
     * @param  string  $token  the key they report with
     * @param  string  $driver
     * @param  string  $driverLabel
     * @param  string  $model
     * @param  string  $effort
     * @param  string  $skipFlag  the driver's own flag to skip its permission questions; blank when it keeps them
     * @param  string  $branch  the branch of its own copy of the project; blank to work in the folder of its parent
     * @param  string  $previousRun  the run whose session it goes on with; blank for a new one
     */
    public function __construct(
        public readonly string $session,
        public readonly string $token,
        public readonly string $driver,
        public readonly string $driverLabel,
        public readonly string $model,
        public readonly string $effort,
        public readonly string $skipFlag,
        public readonly string $branch,
        public readonly string $previousRun,
    ) {}
}
