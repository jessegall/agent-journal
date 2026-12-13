<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\FolderScanWatcher;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\DriverStartOptions;
use Override;

/**
 * Codex as its app server: one long-running program spoken to in JSON-RPC over its standard input and output, with a
 * thread that holds the session and a turn for each prompt.
 */
final readonly class AppServerDriver implements Driver
{
    private const array ARGUMENTS = [
        'app-server',
        '--stdio',
    ];

    public function __construct(private ProgramLauncher $launcher) {}

    /**
     * Starts a run of the Codex app server.
     */
    #[Override]
    public function start(DriverStartOptions $start, DriverListener $events): RunningDriver
    {
        $arguments = [
            ...self::ARGUMENTS,
            ...HookProtocol::effortArguments($start),
        ];

        $program = $start->programStart(CodexAccountProvider::KEY, $arguments);

        $connection = $this->launcher->start($program);
        $run = new AppServerRun($connection, $events);

        $run->initialize($start);

        return $run;
    }

    #[Override]
    public static function key(): string
    {
        return 'codex.app-server';
    }

    #[Override]
    public static function provider(): string
    {
        return CodexAccountProvider::class;
    }

    #[Override]
    public function mark(): DriverMarkData
    {
        return new CodexAccountProvider()->mark();
    }

    #[Override]
    public function fileWatcher(): FileWatcher
    {
        return new FolderScanWatcher();
    }
}
