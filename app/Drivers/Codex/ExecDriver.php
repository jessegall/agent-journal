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

/**
 * Codex as `codex exec`: one program call for each prompt, the first opening a thread and each later one resuming it.
 */
final readonly class ExecDriver implements Driver
{
    public function __construct(private ProgramLauncher $launcher) {}

    /**
     * Starts a run of Codex that executes one call.
     */
    public function start(DriverStartOptions $start, DriverListener $events): RunningDriver
    {
        return new ExecRun($this->launcher, $start, $events);
    }

    public static function key(): string
    {
        return 'codex.exec';
    }

    public static function provider(): string
    {
        return CodexAccountProvider::class;
    }

    public function mark(): DriverMarkData
    {
        return new CodexAccountProvider()->mark();
    }

    public function fileWatcher(): FileWatcher
    {
        return new FolderScanWatcher();
    }
}
