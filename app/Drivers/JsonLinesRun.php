<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Drivers\Contracts\DriverEvents;
use App\Engine\Drivers\Contracts\ProgramConnection;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\DriverExit;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\Enums\DriverExitReason;
use App\Engine\Drivers\Enums\DriverOutputType;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * A running program spoken to in JSON lines: what every such provider run shares, writing lines, reading them, and
 * ending once, whether the program finished or was stopped.
 */
abstract class JsonLinesRun implements RunningDriver
{
    use HasSessionId;

    private bool $hasEnded = false;

    public function __construct(
        private readonly ProgramConnection $connection,
        protected readonly DriverEvents $events,
    ) {
        $this->sessionId = None::create();
    }

    final public function stop(): void
    {
        if ($this->hasEnded) {
            return;
        }

        $this->connection->close();
        $this->end(DriverExitReason::Stopped);
    }

    /**
     * The next line the program wrote; none, and the run's end, once it has ended.
     *
     * @return Option<JsonLine>
     */
    final protected function readJson(): Option
    {
        $line = $this->connection->readLine();

        if ($line->isEmpty()) {
            $this->end(DriverExitReason::Finished);

            return None::create();
        }

        return new Some(JsonLine::fromText($line->get()));
    }

    /**
     * Writes the value to the program as one JSON line.
     *
     * @param  array<string, mixed>  $value
     */
    final protected function writeJson(array $value): void
    {
        $line = json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $this->connection->write($line);
    }

    /**
     * Hands one piece of the program's output to whoever listens to the run.
     */
    final protected function deliver(DriverOutputType $type, string $text): void
    {
        $this->events->output(new DriverOutput($type, $text));
    }

    /**
     * Reports the run's end once, with its reason.
     */
    private function end(DriverExitReason $reason): void
    {
        if ($this->hasEnded) {
            return;
        }

        $this->hasEnded = true;
        $this->events->ended(new DriverExit($reason));
    }
}
