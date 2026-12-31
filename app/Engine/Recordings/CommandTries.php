<?php

declare(strict_types=1);

namespace App\Engine\Recordings;

use App\Engine\Recordings\Data\RecordedMessageData;

/**
 * How often the bus did a command that runs now, and what stands in the recording of its tries.
 */
final class CommandTries
{
    public private(set) int $count = 1;

    /**
     * The numbers of the lines of the tries that were rolled back.
     *
     * @var list<int>
     */
    public private(set) array $undone = [];

    /**
     * The numbers of the lines of this try.
     *
     * @var list<int>
     */
    private array $lines = [];

    /**
     * The failures in this try, which count only when it is the last.
     *
     * @var list<RecordedMessageData>
     */
    public private(set) array $refusals = [];

    /**
     * Notes a line of this try.
     */
    public function addLine(int $number): void
    {
        $this->lines[] = $number;
    }

    /**
     * Keeps a failure in this try until it is known whether the command is done again.
     */
    public function addRefusal(RecordedMessageData $refusal): void
    {
        $this->refusals[] = $refusal;
    }

    /**
     * Begins the next try: what this one did is undone, and its failures refused nothing.
     */
    public function beginNext(): void
    {
        $this->count++;

        array_push($this->undone, ...$this->lines);

        $this->lines = [];
        $this->refusals = [];
    }
}
