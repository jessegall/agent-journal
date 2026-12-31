<?php

declare(strict_types=1);

namespace Tests\Hooks;

use App\Engine\Recordings\Data\RecordedMessageData;
use App\Engine\Recordings\Enums\RecordedType;
use InvalidArgumentException;

/**
 * A recording on disk, of which only where each line stands and what led to it is kept in memory.
 */
final class EventRecording
{
    /**
     * Where each line starts in the file, by its place among the lines.
     *
     * @var list<int>
     */
    private array $offsets = [];

    /**
     * The places of the steps from outside, the first first.
     *
     * @var list<int>
     */
    private array $steps = [];

    /**
     * The places of the lines of each step, itself included, by the place of the step.
     *
     * @var array<int, list<int>>
     */
    private array $chains = [];

    /**
     * @param  resource  $handle
     */
    private function __construct(private $handle) {}

    /**
     * The recording in the file, read once line by line.
     */
    public static function fromFile(string $path): self
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new InvalidArgumentException("No recording stands in {$path}.");
        }

        $recording = new self($handle);

        $recording->index();

        return $recording;
    }

    /**
     * The places of the steps from outside, without those of a try the bus rolled back.
     *
     * @return list<int>
     */
    public function steps(): array
    {
        return $this->steps;
    }

    /**
     * The line at the place.
     */
    public function line(int $place): RecordedMessageData
    {
        fseek($this->handle, $this->offsets[$place]);

        return RecordedMessageData::from(trim((string) fgets($this->handle)));
    }

    /**
     * The step at the place with all it led to.
     *
     * @return list<RecordedMessageData>
     */
    public function chainOf(int $place): array
    {
        return array_map($this->line(...), $this->chains[$place] ?? []);
    }

    /**
     * Notes of each line where it stands and which step it follows from. A number that comes again, as in a file made by
     * repeating one, means the line that came last.
     */
    private function index(): void
    {
        $places = [];
        $causes = [];
        $numbers = [];
        $steps = [];
        $undone = [];

        for ($offset = 0; ($text = fgets($this->handle)) !== false; $offset = ftell($this->handle)) {
            if (trim($text) === '') {
                continue;
            }

            $line = RecordedMessageData::from(trim($text));

            if ($line->type === RecordedType::End) {
                continue;
            }

            if ($line->type === RecordedType::DoneAgain) {
                foreach ($line->undone() as $number) {
                    if (isset($places[$number])) {
                        $undone[$places[$number]] = true;
                    }
                }

                continue;
            }

            $place = count($this->offsets);
            $cause = $line->cause->map(static fn (int $number): int => $places[$number] ?? -1)->getOrElse($place);

            $this->offsets[] = $offset;
            $causes[] = $cause;
            $steps[] = $cause === $place ? $place : ($cause < 0 ? -1 : $steps[$cause]);
            $numbers[] = $line->number;

            $places[$line->number] = $place;
        }

        $this->group($causes, $steps, $undone);
    }

    /**
     * Puts each line that was not undone under its step.
     *
     * @param  list<int>  $causes  the place of the cause of each line, its own for a step, -1 for one not in the file
     * @param  list<int>  $steps  the place of the step of each line
     * @param  array<int, true>  $undone
     */
    private function group(array $causes, array $steps, array $undone): void
    {
        foreach ($causes as $place => $cause) {
            if ($cause < 0 || isset($undone[$cause]) || isset($undone[$place])) {
                $undone[$place] = true;

                continue;
            }

            if ($cause === $place) {
                $this->steps[] = $place;
            }

            $this->chains[$steps[$place]][] = $place;
        }
    }
}
