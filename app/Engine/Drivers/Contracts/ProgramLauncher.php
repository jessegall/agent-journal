<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\ProgramStartOptions;

/**
 * Starts a provider's program, such as in its agent container, and hands back the connection to it: its lines, or
 * its terminal.
 */
interface ProgramLauncher
{
    /**
     * Starts the program and connects to it.
     */
    public function launch(ProgramStartOptions $start): ProgramConnection;

    /**
     * Starts the program in a terminal of its own and connects to that terminal.
     */
    public function launchTerminal(ProgramStartOptions $start): TerminalConnection;
}
