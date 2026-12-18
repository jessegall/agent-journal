<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\Contracts\ProgramConnection;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\DriverExit;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Enums\DriverExitReason;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Generator;
use Override;

/**
 * A run made of one program call per prompt: each call reads the prompt, answers and exits, and the next call
 * resumes the session by its id.
 */
abstract class OneShotRun implements RunningDriver
{
    use HasSessionId;

    private bool $hasEnded = false;

    public function __construct(
        private readonly ProgramLauncher $launcher,
        protected readonly DriverStartOptions $start,
        private readonly DriverListener $events,
    ) {
        $this->sessionId = $start->resumedSessionId;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function send(string $prompt, PromptDelivery $delivery): void
    {
        $program = $this->start->programStart($this->program(), $this->argumentsFor());

        $connection = $this->launcher->start($program);

        try {
            $delivery->transfer(static function () use ($connection, $prompt): void {
                $connection->write($prompt);

                $connection->endInput();
            });

            $this->readTurn($connection);
        } finally {
            $connection->close();
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function stop(): void
    {
        if ($this->hasEnded) {
            return;
        }

        $this->hasEnded = true;

        $this->events->ended(new DriverExit(DriverExitReason::Stopped));
    }

    /**
     * The provider's program, such as claude.
     */
    abstract protected function program(): string;

    /**
     * The call's arguments: a new session's, or one resuming the session.
     *
     * @return list<string>
     */
    abstract protected function argumentsFor(): array;

    /**
     * Reads what the call printed and delivers its answer and the turn's end.
     */
    abstract protected function readTurn(ProgramConnection $connection): void;

    /**
     * Passes the tokens the program reported on to the run's listener.
     */
    final protected function notifyTokens(int $tokens): void
    {
        $this->events->addTokens($tokens);
    }

    /**
     * Passes one piece of the program's output on to the run's listener.
     *
     * @param  DriverOutputType  $type
     * @param  Option<string>  $text  none for a turn that ended without a word
     * @return void
     */
    final protected function deliver(DriverOutputType $type, Option $text = new None()): void
    {
        $this->events->output(new DriverOutput($type, $text));
    }

    /**
     * Reads the lines the program prints, one at a time, until none is left.
     *
     * @param  ProgramConnection  $connection
     * @return Generator<mixed, string>
     */
    final protected static function linesOf(ProgramConnection $connection): Generator
    {
        while (($line = $connection->readLine())->isDefined()) {
            yield $line->get();
        }
    }
}
