<?php

declare(strict_types=1);

namespace Tests\Hooks;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Recordings\Contracts\RecordedLines;
use App\Engine\Recordings\Data\RecordedMessageData;
use Override;

/**
 * The lines a playing journal records, kept by the step they follow from, and only for the latest steps.
 */
final class StepLines implements RecordedLines
{
    /**
     * How many steps keep their lines, so a delayed job of one still counts for it.
     */
    private const int MOST_STEPS = 500;

    /**
     * The step that is played now, by its place in the recording.
     */
    private int $playing = 0;

    private int $last = 0;

    /**
     * @var array<int, list<RecordedMessageData>>
     */
    private array $steps = [];

    /**
     * The step of each kept line, by its number.
     *
     * @var array<int, int>
     */
    private array $stepOf = [];

    /**
     * The steps that got a line since they were last taken.
     *
     * @var array<int, true>
     */
    private array $touched = [];

    /**
     * Has the lines that follow from nothing be those of the step at the place.
     */
    public function play(int $place): void
    {
        $this->playing = $place;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function add(string $recordingId, RecordedMessageData $message): int
    {
        if ($message->type->isProgress()) {
            return 0;
        }

        $number = ++$this->last;
        $step = $message->cause->map(fn (int $cause): int => $this->stepOf[$cause] ?? $this->playing)
            ->getOrElse($this->playing);

        // As text and back, as a recording keeps it, so both sides compare alike.
        $this->steps[$step][] = RecordedMessageData::from($message->withNumber($number)->toJson());
        $this->stepOf[$number] = $step;
        $this->touched[$step] = true;

        $this->forgetOldest();

        return $number;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function take(string $recordingId, int $seconds): Option
    {
        return new None();
    }

    /**
     * The lines of each step that got one since the last time, by its place.
     *
     * @return array<int, list<RecordedMessageData>>
     */
    public function takeTouched(): array
    {
        $touched = array_intersect_key($this->steps, $this->touched);

        $this->touched = [];

        return $touched;
    }

    private function forgetOldest(): void
    {
        while (count($this->steps) > self::MOST_STEPS) {
            $oldest = array_key_first($this->steps);

            foreach ($this->steps[$oldest] as $line) {
                unset($this->stepOf[$line->number]);
            }

            unset($this->steps[$oldest], $this->touched[$oldest]);
        }
    }
}
