<?php

declare(strict_types=1);

namespace Tests\Support\Journal;

use App\Engine\Recordings\Data\RecordedMessageData;
use App\Engine\Recordings\Enums\RecordedType;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * What journal:record-events wrote of a running journal, read for a test that plays it again.
 */
final readonly class RecordedRun
{
    /**
     * @param  list<RecordedMessageData>  $lines
     * @param  array<string, string>  $ids  the id in the test by the recorded id, of what was there before
     * @param  list<int>  $cutOff  the numbers of the steps whose chain still ran when the recording ended
     */
    private function __construct(public array $lines, public array $ids = [], public array $cutOff = []) {}

    /**
     * The run in the file.
     */
    public static function fromFile(string $path): self
    {
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($lines === false || $lines === []) {
            throw new InvalidArgumentException("No recorded run stands in {$path}.");
        }

        return self::ofLines(array_map(static fn (string $line) => RecordedMessageData::from($line), $lines));
    }

    /**
     * The run of the lines, of which the last may name what was cut off.
     *
     * @param  list<RecordedMessageData>  $lines
     * @return self
     */
    public static function ofLines(array $lines): self
    {
        $last = array_last($lines);

        if ($last->type !== RecordedType::End) {
            return new self(self::withoutUndone($lines));
        }

        return new self(self::withoutUndone(array_slice($lines, 0, -1)), cutOff: $last->cutOff());
    }

    /**
     * The lines without the tries of a command that the bus rolled back and did again, so its work counts once.
     *
     * @param  list<RecordedMessageData>  $lines
     * @return list<RecordedMessageData>
     */
    private static function withoutUndone(array $lines): array
    {
        $undoneLists = array_map(static fn (RecordedMessageData $line): array => $line->undone(), $lines);
        $undone = array_fill_keys(array_merge(...$undoneLists), true);
        $kept = [];

        foreach ($lines as $line) {
            if (isset($undone[$line->cause->getOrElse(0)])) {
                $undone[$line->number] = true;
            }

            if (! isset($undone[$line->number]) && $line->type !== RecordedType::DoneAgain) {
                $kept[] = $line;
            }
        }

        return $kept;
    }

    /**
     * The same run, in which records from before the recording are those of the test, such as who acts.
     *
     * @param  array<string, string>  $ids  the id in the test by the recorded id
     * @return self
     */
    public function with(array $ids): self
    {
        return new self($this->lines, [...$this->ids, ...$ids], $this->cutOff);
    }

    /**
     * The recorded ids of everyone who took a step, the first first.
     *
     * @return list<string>
     */
    public function actorIds(): array
    {
        $ids = [];

        foreach ($this->steps() as $step) {
            foreach ($step->actorId as $id) {
                $ids[$id] = true;
            }
        }

        return array_keys($ids);
    }

    /**
     * When the first step was taken. Travel there before you make records, when the steps hold dates.
     */
    public function startedAt(): CarbonImmutable
    {
        return $this->lines[0]->recordedAt;
    }

    /**
     * The commands and events that nothing recorded led to.
     *
     * @return list<RecordedMessageData>
     */
    public function steps(): array
    {
        return array_values(array_filter(
            $this->lines,
            static fn (RecordedMessageData $line): bool => $line->isStep(),
        ));
    }
}
