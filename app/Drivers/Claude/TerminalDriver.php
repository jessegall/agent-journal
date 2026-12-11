<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Engine\Drivers\Accounts\Enums\AccountProvider;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverEvents;
use App\Engine\Drivers\Contracts\HookLog;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\DriverStart;

/**
 * Claude as its own program in a terminal: its hooks report what it does, and its Stop hook ends each turn.
 */
final readonly class TerminalDriver implements Driver
{
    public const string KEY = 'claude.terminal';

    public function __construct(private ProgramLauncher $launcher, private HookLog $hookLog) {}

    /**
     * Starts a run of Claude Code in a terminal.
     */
    public function start(DriverStart $start, DriverEvents $events): RunningDriver
    {
        return new TerminalRun($this->launcher, $this->hookLog, $start, $events);
    }

    public function mark(): DriverMarkData
    {
        return AccountProvider::Claude->mark();
    }
}
