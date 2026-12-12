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
 * Codex as `codex exec`: one program call for each prompt, the first opening a thread and each later one resuming it.
 */
final readonly class ExecDriver implements Driver
{
    public function __construct(private ProgramLauncher $launcher) {}

    /**
     * Starts a run of Codex that executes one call.
     */
    #[Override]
    public function start(DriverStartOptions $start, DriverListener $events): RunningDriver
    {
        return new ExecRun($this->launcher, $start, $events);
    }

    #[Override]
    public static function key(): string
    {
        return 'codex.exec';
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
