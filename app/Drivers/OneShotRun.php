<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Drivers\Contracts\DriverEvents;
use App\Engine\Drivers\Contracts\ProgramConnection;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\DriverExit;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\DriverStart;
use App\Engine\Drivers\Enums\DriverExitReason;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\ProgramStart;

/**
 * A conversation held across one program call per prompt: each call reads the prompt until its input ends, answers
 * and exits, and the next call resumes the conversation by its session.
 */
abstract class OneShotRun implements RunningDriver
{
    protected string $sessionId;

    private bool $hasEnded = false;

    public function __construct(
        private readonly ProgramLauncher $launcher,
        protected readonly DriverStart $start,
        private readonly DriverEvents $events,
    ) {
        $this->sessionId = $start->resumedSessionId->getOrElse('');
    }

    final public function send(string $prompt): void
    {
        $arguments = $this->argumentsFor();

        $program = new ProgramStart(
            $this->program(),
            $arguments,
            $this->start->workingDirectory,
            $this->start->accountId,
            $this->start->environment,
        );

        $connection = $this->launcher->launch($program);
        $connection->write($prompt);
        $connection->endInput();
        $this->readTurn($connection);
        $connection->close();
    }

    final public function stop(): void
    {
        if ($this->hasEnded) {
            return;
        }

        $this->hasEnded = true;
        $this->events->ended(new DriverExit(DriverExitReason::Stopped));
    }

    final public function sessionId(): string
    {
        return $this->sessionId;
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
     * Hands one piece of the program's output to whoever listens to the run.
     */
    final protected function deliver(DriverOutputType $type, string $text): void
    {
        $this->events->output(new DriverOutput($type, $text));
    }

    /**
     * Reads the lines the program prints, one at a time, until none is left.
     *
     * @return iterable<string>
     */
    final protected static function linesOf(ProgramConnection $connection): iterable
    {
        while (($line = $connection->readLine())->isDefined()) {
            yield $line->get();
        }
    }
}
