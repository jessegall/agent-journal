<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Engine\Drivers\Accounts\Enums\AccountProvider;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverEvents;
use App\Engine\Drivers\Contracts\HookLog;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\DriverStart;

/**
 * Codex as its own program in a terminal: its hooks report what it does, and its Stop hook ends each turn.
 */
final readonly class TerminalDriver implements Driver
{
    public const string KEY = 'codex.terminal';

    public function __construct(private ProgramLauncher $launcher, private HookLog $hookLog) {}

    /**
     * Starts a run of Codex in a terminal.
     */
    public function start(DriverStart $start, DriverEvents $events): RunningDriver
    {
        return new TerminalRun($this->launcher, $this->hookLog, $start, $events);
    }

    public function mark(): DriverMarkData
    {
        return AccountProvider::Codex->mark();
    }
}
