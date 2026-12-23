<?php

declare(strict_types=1);

namespace App\Drivers\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * The processes the waiter beside a terminal starts and stops for its agent.
 */
final class TerminalProcessWorkData extends JournalData
{
    /**
     * @param  list<TerminalProcessStartData>  $starts
     * @param  list<string>  $stops  the ids of the processes to stop
     * @param  list<string>  $segments  the ids of the segments of the agent's shell lines to end
     */
    public function __construct(
        #[DataCollectionOf(TerminalProcessStartData::class)]
        public readonly array $starts,
        public readonly array $stops,
        public readonly array $segments = [],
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
     * The work of ending the segments of a shell line.
     *
     * @param  list<string>  $segmentIds
     * @return self
     */
    public static function ofSegmentStops(array $segmentIds): self
    {
        return new self([], [], $segmentIds);
    }

    /**
     * This work followed by the other's.
     */
    public function followedBy(self $other): self
    {
        $starts = array_filter(
            [...$this->starts, ...$other->starts],
            static fn (TerminalProcessStartData $start): bool => ! in_array($start->process, $other->stops, true),
        );

        return new self(
            array_values($starts),
            [...$this->stops, ...$other->stops],
            [...$this->segments, ...$other->segments],
        );
    }

    /**
     * Whether nothing waits.
     */
    public function isEmpty(): bool
    {
        return $this->starts === [] && $this->stops === [] && $this->segments === [];
    }
}
