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
use Override;
use PHPUnit\Framework\Assert;
use Tests\Support\Dto\RecordedLine;

/**
 * A driver played from a real, sanitized recording. Each start takes the recording's next generation, checks its
 * arguments, and answers each line written with the recorded output.
 */
final class RecordedDriver implements DriverLauncher
{
    /**
     * What a test says of a start that differs from the recorded one.
     */
    private const string WRONG_ARGUMENTS = 'The driver was started with other arguments than recorded.';

    /**
     * @var list<DriverProcessOptions>
     */
    public array $starts = [];

    /**
     * @var list<RecordedTerminal>
     */
    public array $terminals = [];

    /**
     * How many drivers had been started each time the open ones were ended.
     *
     * @var list<int>
     */
    public array $startsBeforeEnding = [];

    /**
     * The ids of the actors whose container was stopped.
     *
     * @var list<string>
     */
    public array $stoppedContainers = [];

    /**
     * The hook calls the recorded terminals show, which a driver in a terminal reads as its run's hook log.
     */
    public readonly RecordedHookLog $hookLog;

    /**
     * @var array<string, list<RecordedLine>>
     */
    private array $generations = [];

    /**
     * @param  list<RecordedLine>  $recording
     */
    public function __construct(array $recording)
    {
        $this->hookLog = new RecordedHookLog();

        foreach ($recording as $entry) {
            $this->generations[$entry->generation][] = $entry;
        }
    }

    /**
     * Reads a recording from a file, one entry to a line.
     */
    public static function fromFile(string $path): self
    {
        $text = (string) file_get_contents($path);
        $segments = explode("\n", $text);
        $lines = array_filter($segments);
        $recording = array_map(RecordedLine::ofJson(...), $lines);

        return new self(array_values($recording));
    }

    /**
     * Starts the next recorded driver run, checking the arguments against the recording.
     */
    #[Override]
    public function start(DriverProcessOptions $start): DriverConnection
    {
        $entries = $this->nextStartOf($start);

        return new RecordedConnection($entries);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function endOpenDrivers(string $actorId): void
    {
        $this->startsBeforeEnding[] = count($this->starts);
    }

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
    public function stopAgentContainer(string $actorId): void
    {
        $this->stoppedContainers[] = $actorId;
    }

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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startTerminal(DriverProcessOptions $start): TerminalConnection
    {
        $entries = $this->nextStartOf($start);
        $terminal = new RecordedTerminal($entries, $this->hookLog);

        $this->terminals[] = $terminal;

        return $terminal;
    }

    /**
     * The next recorded start's entries, after checking it was started with the recorded arguments.
     *
     * @param  DriverProcessOptions  $start
     * @return list<RecordedLine>
     */
    private function nextStartOf(DriverProcessOptions $start): array
    {
        $this->starts[] = $start;

        $generation = array_shift($this->generations) ?? Assert::fail('The recording holds no more launches.');

        RecordedConnection::assertMatchesRecording($generation[0]->line, $start->arguments, self::WRONG_ARGUMENTS);

        return array_slice($generation, 1);
    }
}
