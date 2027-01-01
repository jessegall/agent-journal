<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\Exceptions\CommandsStillRunning;
use App\Engine\Drivers\Exceptions\DriverStartRefused;
use App\Engine\Drivers\Exceptions\StartNotReady;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\AgentSession;

/**
 * Starts a provider's driver, such as in its agent container, and hands back the connection to it: its lines, or
 * its terminal.
 */
interface DriverLauncher
{
    /**
     * The setting for how many minutes a driver stays open after a turn; 0 for not at all.
     */
    public const string OPEN_MINUTES = 'drivers.open_minutes';

    public const int OPEN_MINUTES_DEFAULT = 15;

    /**
     * Starts the driver and connects to it.
     */
    public function start(DriverProcessOptions $start): DriverConnection;

    /**
     * Starts the driver in a terminal of its own and connects to that terminal.
     */
    public function startTerminal(DriverProcessOptions $start): TerminalConnection;

    /**
     * Ends every driver that still stays open in the actor's agent container; nothing when there is none.
     *
     * @param  string  $actorId
     *
     * @throws DriverStartRefused when one still runs
     */
    public function endOpenDrivers(string $actorId): void;

    /**
     * Whether a program runs in the actor's agent container beside those that keep it open; not when it has none.
     */
    public function isAgentContainerAtWork(string $actorId): bool;

    /**
     * Stops the container the actor's turns run in, so what it left running there ends; nothing when it has none.
     */
    public function stopAgentContainer(string $actorId): void;

    /**
     * The steps the start takes; none when the actor's driver is open already. A start that would replace the actor's
     * container while commands it started there still run is refused.
     *
     * @param  DriverProcessOptions  $start
     * @return list<StartStep>
     *
     * @throws StartNotReady while the image the start runs on is still being built
     * @throws CommandsStillRunning naming those commands
     */
    public function stepsOf(DriverProcessOptions $start): array;

    /**
     * Refuses while the provider's image is not built yet, and has it built.
     *
     * @param  AccountProvider  $provider
     *
     * @throws StartNotReady
     */
    public function assertImageReady(AccountProvider $provider): void;

    /**
     * The receipt of the image the agent's driver runs on, for a launcher that runs drivers in images; none for one
     * that runs them without.
     *
     * @param  Actor  $actor
     * @param  AccountProvider  $provider
     * @param  Option<AgentSession>  $session  the session the start resumes
     * @return Option<DriverImageData>
     *
     * @throws DriverStartRefused
     */
    public function driverImageFor(Actor $actor, AccountProvider $provider, Option $session = new None()): Option;
}
