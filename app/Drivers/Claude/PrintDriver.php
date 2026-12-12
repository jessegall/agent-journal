<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\FolderScanWatcher;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\DriverStartOptions;

/**
 * Claude as plain `claude --print`: one call for each prompt, its hooks reporting what it does and its printed answer
 * closing the turn.
 */
final readonly class PrintDriver implements Driver
{
    public function __construct(private ProgramLauncher $launcher) {}

    /**
     * Starts a run of Claude Code that reports through its hooks.
     */
    public function start(DriverStartOptions $start, DriverListener $events): RunningDriver
    {
        return new PrintRun($this->launcher, $start, $events);
    }

    public static function key(): string
    {
        return 'claude.hooks';
    }

    public static function provider(): string
    {
        return ClaudeAccountProvider::class;
    }

    public function mark(): DriverMarkData
    {
        return new ClaudeAccountProvider()->mark();
    }

    public function fileWatcher(): FileWatcher
    {
        return new FolderScanWatcher();
    }
}
