<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\DockerDriverLauncher;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverConnection;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Contracts\TerminalConnection;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Override;
use Tests\Support\RecordedDriver;

/**
 * Starts a turn in the agent's container against the Docker mock, as the journal does, and plays what the driver in it
 * says from a recording.
 */
final readonly class ContainerRecordedLauncher implements DriverLauncher
{
    /**
     * @param  DockerDriverLauncher  $containers
     * @param  RecordedDriver  $recording
     * @param  Closure(): mixed  $work  what happens once the container runs, before the driver gets its prompt
     */
    public function __construct(
        private DockerDriverLauncher $containers,
        private RecordedDriver $recording,
        private Closure $work,
    ) {}

    #[Override]
    public function start(DriverProcessOptions $start): DriverConnection
    {
        $this->containers->start($start);

        ($this->work)();

        return $this->recording->start($start);
    }

    #[Override]
    public function startTerminal(DriverProcessOptions $start): TerminalConnection
    {
        return $this->recording->startTerminal($start);
    }

    #[Override]
    public function endOpenDrivers(string $actorId): void
    {
        $this->containers->endOpenDrivers($actorId);
    }

    #[Override]
    public function isAgentContainerAtWork(string $actorId): bool
    {
        return $this->containers->isAgentContainerAtWork($actorId);
    }

    #[Override]
    public function stopAgentContainer(string $actorId): void
    {
        $this->containers->stopAgentContainer($actorId);
    }

    #[Override]
    public function stepsOf(DriverProcessOptions $start): array
    {
        return $this->containers->stepsOf($start);
    }

    #[Override]
    public function assertImageReady(AccountProvider $provider): void
    {
        $this->containers->assertImageReady($provider);
    }

    #[Override]
    public function driverImageFor(Actor $actor, AccountProvider $provider, Option $session = new None()): Option
    {
        return $this->containers->driverImageFor($actor, $provider, $session);
    }
}
