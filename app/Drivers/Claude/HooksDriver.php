<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverEvents;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\DriverStart;

/**
 * Claude as plain `claude --print`: one call for each prompt, its hooks reporting what it does and its printed answer
 * closing the turn.
 */
final readonly class HooksDriver implements Driver
{
    public const string KEY = 'claude.hooks';

    public function __construct(private ProgramLauncher $launcher) {}

    /**
     * Starts a run of Claude Code that reports through its hooks.
     */
    public function start(DriverStart $start, DriverEvents $events): RunningDriver
    {
        $windowedStart = ContextWindow::addTo($start);

        return new HooksRun($this->launcher, $windowedStart, $events);
    }
}
