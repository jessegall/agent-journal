<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Engine\Drivers\Accounts\Enums\AccountProvider;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverEvents;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\DriverStart;

/**
 * Codex as `codex exec`: one program call for each prompt, the first opening a thread and each later one resuming it.
 */
final readonly class ExecDriver implements Driver
{
    public const string KEY = 'codex.exec';

    public function __construct(private ProgramLauncher $launcher) {}

    /**
     * Starts a run of Codex that executes one call.
     */
    public function start(DriverStart $start, DriverEvents $events): RunningDriver
    {
        return new ExecRun($this->launcher, $start, $events);
    }

    public function mark(): DriverMarkData
    {
        return AccountProvider::Codex->mark();
    }
}
