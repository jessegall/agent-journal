<?php

declare(strict_types=1);

namespace App\Engine\Recordings;

use App\Engine\Recordings\Contracts\RecordedLines;
use App\Engine\Recordings\Data\RecordedMessageData;
use App\Engine\Recordings\Dto\Recording;
use Carbon\CarbonImmutable;
use Closure;

/**
 * Takes the lines all programs add and writes the whole chains among them to the file.
 */
final class RecordingWriter
{
    /**
     * The seconds it waits for a line before it looks whether the time is over.
     */
    private const int WAIT_SECONDS = 1;

    private readonly RecordingChains $chains;

    private int $count = 0;

    /**
     * The number of the last line written.
     */
    private int $lastNumber = 0;

    public function __construct(
        public readonly Recording $recording,
        private readonly RecordedLines $lines,
        private readonly RecordingFile $file,
    ) {
        $this->chains = new RecordingChains();
    }

    /**
     * How many commands, events and refusals it wrote.
     */
    public function count(): int
    {
        return $this->count;
    }

    /**
     * Leaves the next line out, and with it all that follows from it.
     */
    public function skip(): void
    {
        $this->lines->take($this->recording->id, self::WAIT_SECONDS);
    }

    /**
     * Writes each line until the time, or until a stop is requested.
     *
     * @param  CarbonImmutable  $end
     * @param  Closure(): bool  $isStopping
     */
    public function writeUntil(CarbonImmutable $end, Closure $isStopping): void
    {
        while (! $isStopping() && CarbonImmutable::now()->lessThan($end)) {
            $this->writeNext();
        }
    }

    /**
     * Writes what still follows from the chains that run, until they ended or it is the time, and then the last line.
     * No new chain starts meanwhile. Gives the class of each step that was cut off, by its number.
     *
     * @param  CarbonImmutable  $deadline
     * @return array<int, string>
     */
    public function finish(CarbonImmutable $deadline): array
    {
        $this->chains->close();

        while ($this->chains->runUntil($deadline) && CarbonImmutable::now()->lessThan($deadline)) {
            $this->writeNext();
        }

        $cutOff = $this->chains->unfinished();

        $this->file->add(RecordedMessageData::end($this->lastNumber + 1, $cutOff));

        return $cutOff;
    }

    /**
     * Writes the next line when it belongs to a chain of the recording.
     */
    private function writeNext(): void
    {
        foreach ($this->lines->take($this->recording->id, self::WAIT_SECONDS) as $line) {
            if ($this->chains->accepts($line)) {
                $this->file->add($line);

                $this->count++;
                $this->lastNumber = $line->number;
            }
        }
    }
}
