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
use App\Engine\Records\Attributes\DecodesAnyJson;
use Override;
use PHPUnit\Framework\Assert;

/**
 * A program played from a real, sanitized recording. Each start takes the recording's next generation, checks its
 * arguments, and answers each line written with the recorded output.
 */
final class RecordedProgram implements ProgramLauncher
{
    /**
     * @var list<ProgramStartOptions>
     */
    public array $starts = [];

    /**
     * @var list<RecordedTerminal>
     */
    public array $terminals = [];

    /**
     * The hook calls the recorded terminals show, which a driver in a terminal reads as its run's hook log.
     */
    public readonly RecordedHookLog $hookLog;

    /**
     * @var array<string, list<array{direction: string, line: string}>>
     */
    private array $generations = [];

    /**
     * @param  list<array{direction: string, generation: string, line: string}>  $recording
     */
    public function __construct(array $recording)
    {
        $this->hookLog = new RecordedHookLog();

        foreach ($recording as $entry) {
            $this->generations[$entry['generation']][] = [
                'direction' => $entry['direction'],
                'line' => $entry['line'],
            ];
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
        $recording = array_map(self::entryOf(...), $lines);

        return new self(array_values($recording));
    }

    /**
     * Starts the next recorded program run, checking the arguments against the recording.
     */
    #[Override]
    public function start(ProgramStartOptions $start): ProgramConnection
    {
        $entries = $this->nextStartOf($start);

        return new RecordedConnection($entries);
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startTerminal(ProgramStartOptions $start): TerminalConnection
    {
        $entries = $this->nextStartOf($start);
        $terminal = new RecordedTerminal($entries, $this->hookLog);

        $this->terminals[] = $terminal;

        return $terminal;
    }

    /**
     * The next recorded start's entries, after checking it was started with the recorded arguments.
     *
     * @param  ProgramStartOptions  $start
     * @return list<array{direction: string, line: string}>
     */
    private function nextStartOf(ProgramStartOptions $start): array
    {
        $this->starts[] = $start;

        $generation = array_shift($this->generations) ?? Assert::fail('The recording holds no more launches.');
        $message = 'The program was started with other arguments than recorded.';

        RecordedConnection::assertMatchesRecording($generation[0]['line'], $start->arguments, $message);

        return array_slice($generation, 1);
    }

    /**
     * The entry one line of a recording holds.
     *
     * @param  string  $line
     * @return array{direction: string, generation: string, line: string}
     */
    #[DecodesAnyJson]
    private static function entryOf(string $line): array
    {
        return json_decode($line, true, flags: JSON_THROW_ON_ERROR);
    }
}
