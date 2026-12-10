<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\ProgramStart;

/**
 * Launches a provider's program, such as in its agent container, and hands back the connection to it: its lines, or
 * its terminal.
 */
interface ProgramLauncher
{
    /**
     * Launches the program and connects to it.
     */
    public function launch(ProgramStart $start): ProgramConnection;

    /**
     * Launches the program in a terminal of its own and connects to that terminal.
     */
    public function launchTerminal(ProgramStart $start): TerminalConnection;
}
