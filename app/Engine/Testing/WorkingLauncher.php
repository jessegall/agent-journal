<?php

declare(strict_types=1);

namespace App\Engine\Testing;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\ProgramConnection;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Contracts\TerminalConnection;
use App\Engine\Drivers\ProgramStartOptions;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Override;

/**
 * Does the given work while the program starts, and then plays the recording: what happens between a start and its prompt.
 */
final readonly class WorkingLauncher implements ProgramLauncher
{
    /**
     * @param  RecordedProgram  $recording
     * @param  Closure(): mixed  $work
     */
    public function __construct(private RecordedProgram $recording, private Closure $work) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function start(ProgramStartOptions $start): ProgramConnection
    {
        ($this->work)();

        return $this->recording->start($start);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startTerminal(ProgramStartOptions $start): TerminalConnection
    {
        return $this->recording->startTerminal($start);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function agentContainerStartedAt(string $actorId): Option
    {
        return None::create();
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
    public function assertStartable(ProgramStartOptions $start): void {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function programImageFor(Actor $actor, AccountProvider $provider, Option $session = new None()): Option
    {
        return None::create();
    }
}
