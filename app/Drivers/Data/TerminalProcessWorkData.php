<?php

declare(strict_types=1);

namespace App\Drivers\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * The processes and the subagents the waiter beside a terminal starts for its agent, and the processes it stops.
 */
final class TerminalProcessWorkData extends JournalData
{
    /**
     * @param  list<TerminalProcessStartData>  $starts
     * @param  list<string>  $stops  the ids of the processes to stop
     * @param  list<TerminalSubagentStartData>  $subagents
     */
    public function __construct(
        #[DataCollectionOf(TerminalProcessStartData::class)]
        public readonly array $starts,
        public readonly array $stops,
        #[DataCollectionOf(TerminalSubagentStartData::class)]
        public readonly array $subagents = [],
    ) {}

    /**
     * The work of one start.
     */
    public static function ofStart(TerminalProcessStartData $start): self
    {
        return new self([$start], []);
    }

    /**
     * The work of one stop of the process.
     */
    public static function ofStop(string $processId): self
    {
        return new self([], [$processId]);
    }

    /**
     * The work of the start of one subagent.
     */
    public static function ofSubagent(TerminalSubagentStartData $subagent): self
    {
        return new self([], [], [$subagent]);
    }

    /**
     * This work followed by the other's.
     */
    public function followedBy(self $other): self
    {
        return new self(
            [...$this->starts, ...$other->starts],
            [...$this->stops, ...$other->stops],
            [...$this->subagents, ...$other->subagents],
        );
    }

    /**
     * Whether nothing waits.
     */
    public function isEmpty(): bool
    {
        return $this->starts === [] && $this->stops === [] && $this->subagents === [];
    }
}
