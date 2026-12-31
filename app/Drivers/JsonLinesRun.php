<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Drivers\Contracts\DriverConnection;
use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * A running driver that reads and writes JSON lines. It ends once, whether the driver finished or was stopped.
 */
abstract class JsonLinesRun implements RunningDriver
{
    use HasSessionId;

    private bool $hasEnded = false;

    /**
     * Whether the last turn completed, so the driver may stay open for the next one.
     */
    private bool $hasCompletedTurn = false;

    public function __construct(
        private readonly DriverConnection $connection,
        protected readonly DriverListener $events,
    ) {
        $this->sessionId = None::create();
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

        if ($this->hasCompletedTurn) {
            $this->connection->letGo();
        } else {
            $this->connection->close();
        }

        $this->hasEnded = true;
    }

    /**
     * The next line the driver wrote; none, and the run's end, once it has ended.
     *
     * @return Option<JsonLine>
     */
    final protected function readJson(): Option
    {
        $line = $this->events->patience()->nextLine($this->connection);

        if ($line->isEmpty()) {
            $this->hasEnded = true;

            return None::create();
        }

        return new Some(JsonLine::fromText($line->get()));
    }

    /**
     * Writes the value to the driver as one JSON line.
     *
     * @param  array<string, mixed>  $value
     */
    final protected function writeJson(array $value): void
    {
        $line = json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $this->connection->write($line);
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
        $this->hasCompletedTurn = $type->is(DriverOutputType::TurnCompleted);

        $this->events->output(new DriverOutput($type, $text));
    }
}
