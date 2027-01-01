<?php

declare(strict_types=1);

namespace Tests\Support;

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

/**
 * Does the given work while the driver starts, and then plays the recording: what happens between a start and its prompt.
 */
final readonly class WorkingLauncher implements DriverLauncher
{
    /**
     * @param  RecordedDriver  $recording
     * @param  Closure(): mixed  $work
     */
    public function __construct(private RecordedDriver $recording, private Closure $work) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function start(DriverProcessOptions $start): DriverConnection
    {
        ($this->work)();

        return $this->recording->start($start);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startTerminal(DriverProcessOptions $start): TerminalConnection
    {
        return $this->recording->startTerminal($start);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function endOpenDrivers(string $actorId): void {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isAgentContainerAtWork(string $actorId): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stopAgentContainer(string $actorId): void {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stepsOf(DriverProcessOptions $start): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function assertImageReady(AccountProvider $provider): void {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function driverImageFor(Actor $actor, AccountProvider $provider, Option $session = new None()): Option
    {
        return None::create();
    }
}
