<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Drivers\Contracts\DriverConnection;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\Enums\PromptOutcome;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Drivers\ProviderPatience;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Generator;
use Override;

/**
 * A run made of one driver call per prompt: each call reads the prompt, answers and exits, and the next call
 * resumes the session by its id.
 */
abstract class OneShotRun implements RunningDriver
{
    use HasSessionId;

    public function __construct(
        private readonly DriverLauncher $launcher,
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
        $executable = $this->start->processStart($this->executable(), $this->argumentsFor())
            ->withSettings($this->settings());

        $connection = $this->launcher->start($executable);

        try {
            $delivery->transfer(static fn (): PromptOutcome => self::handOver($connection, $prompt));

            $this->readTurn($connection);
        } finally {
            $connection->close();
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function stop(): void {}

    /**
     * The provider's driver, such as claude.
     */
    abstract protected function executable(): string;

    /**
     * The call's arguments: a new session's, or one resuming the session.
     *
     * @return list<string>
     */
    abstract protected function argumentsFor(): array;

    /**
     * The settings the driver reads from a file of its run; none for one that takes them all as arguments.
     *
     * @return Option<string>
     */
    protected function settings(): Option
    {
        return new None();
    }

    /**
     * Reads what the call printed and delivers its answer and the turn's end.
     */
    abstract protected function readTurn(DriverConnection $connection): void;

    /**
     * Writes the whole prompt to the call and ends its input.
     */
    private static function handOver(DriverConnection $connection, string $prompt): PromptOutcome
    {
        $connection->write($prompt);

        $connection->endInput();

        return PromptOutcome::Taken;
    }

    /**
     * Passes the tokens the driver reported on to the run's listener.
     */
    final protected function notifyTokens(int $tokens): void
    {
        $this->events->addTokens($tokens);
    }

    /**
     * Passes one piece of the driver's output on to the run's listener.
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
     * How long the turn waits for the provider.
     */
    final protected function patience(): ProviderPatience
    {
        return $this->events->patience();
    }

    /**
     * Reads the lines the driver prints, one at a time, until none is left or its provider keeps it waiting too long.
     *
     * @param  DriverConnection  $connection
     * @return Generator<mixed, string>
     */
    final protected function linesOf(DriverConnection $connection): Generator
    {
        while (($line = $this->patience()->nextLine($connection))->isDefined()) {
            yield $line->get();
        }
    }
}
