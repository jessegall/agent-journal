<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\Exceptions\ProgramStartRefused;
use App\Engine\Drivers\ProgramStartOptions;
use Carbon\CarbonImmutable;
use PhpOption\Option;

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
     * When the container the actor's turns run in started; none while no such container runs.
     *
     * @param  string  $actorId
     * @return Option<CarbonImmutable>
     */
    public function agentContainerStartedAt(string $actorId): Option;

    /**
     * Stops the container the actor's turns run in, so what it left running there ends; nothing when it has none.
     */
    public function stopAgentContainer(string $actorId): void;

    /**
     * Refuses a start that would replace the actor's container while commands it started there still run.
     *
     * @param  ProgramStartOptions  $start
     *
     * @throws ProgramStartRefused naming those commands
     */
    public function assertStartable(ProgramStartOptions $start): void;
}
