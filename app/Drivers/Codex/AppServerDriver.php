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
use App\Engine\Drivers\ProgramStart;

/**
 * Codex as its app server: one long-running program spoken to in JSON-RPC over its standard input and output, with a
 * thread that holds the session and a turn for each prompt.
 */
final readonly class AppServerDriver implements Driver
{
    public const string KEY = 'codex.app-server';

    private const string PROGRAM = 'codex';

    private const array ARGUMENTS = [
        'app-server',
        '--stdio',
    ];

    public function __construct(private ProgramLauncher $launcher) {}

    /**
     * Starts a run of the Codex app server.
     */
    public function start(DriverStart $start, DriverEvents $events): RunningDriver
    {
        $arguments = [...self::ARGUMENTS, ...Hooks::effortOptions($start)];
        $program = new ProgramStart(
            self::PROGRAM,
            $arguments,
            $start->workingDirectory,
            $start->accountId,
            $start->environment,
        );

        $connection = $this->launcher->launch($program);
        $run = new AppServerRun($connection, $events);
        $run->initialize($start);

        return $run;
    }

    public function mark(): DriverMarkData
    {
        return AccountProvider::Codex->mark();
    }
}
