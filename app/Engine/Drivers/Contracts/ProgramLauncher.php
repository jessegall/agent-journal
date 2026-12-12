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
    public function start(ProgramStartOptions $start): ProgramConnection;

    /**
     * Starts the program in a terminal of its own and connects to that terminal.
     */
    public function startTerminal(ProgramStartOptions $start): TerminalConnection;

    /**
     * Stops the container the actor's turns run in, so what it left running there ends; nothing when it has none.
     */
    public function stopAgentContainer(string $actorId): void;
}
