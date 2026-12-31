<?php

declare(strict_types=1);

namespace App\Engine\Recordings\Data;

use App\Engine\Attributes\RawData;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Recordings\Dto\Recording;
use App\Engine\Recordings\Enums\RecordedType;
use Carbon\CarbonImmutable;

/**
 * One line of a recording: a command, an event or a refusal, in the order in which they came.
 */
final class RecordedMessageData extends JournalData
{
    /**
     * The names of the values of the lines that hold no command or event.
     */
    private const string CUT_OFF = 'cutOff';

    private const string TRIES = 'tries';

    private const string UNDONE = 'undone';

    private const string JOB_ID = 'jobId';

    private const string DELAY = 'delay';

    /**
     * @param  int  $number  its place among all programs, 0 until it has one
     * @param  CarbonImmutable  $recordedAt
     * @param  RecordedType  $type
     * @param  string  $class
     * @param  array<string, mixed>  $values  its public values, by their name
     * @param  Option<int>  $cause  the number of the command or event it came from; none for a step from outside
     * @param  Option<string>  $actorId  who acted
     * @param  Option<string>  $stored  a step from outside as PHP stores it; none for one that holds a secret
     */
    public function __construct(
        public readonly int $number,
        public readonly CarbonImmutable $recordedAt,
        public readonly RecordedType $type,
        public readonly string $class,
        #[RawData('the values of any command or event')]
        public readonly array $values,
        public readonly Option $cause = new None(),
        public readonly Option $actorId = new None(),
        public readonly Option $stored = new None(),
    ) {}

    /**
     * What happened to a job of a chain.
     *
     * @param  RecordedType  $type
     * @param  string  $class
     * @param  int  $cause  the number of the line the job follows from
     * @param  string  $jobId  empty for the step itself
     * @param  int  $delay  the seconds before a worker may take it
     * @return self
     */
    public static function progress(RecordedType $type, string $class, int $cause, string $jobId, int $delay): self
    {
        return new self(
            0,
            CarbonImmutable::now(),
            $type,
            $class,
            [
                self::JOB_ID => $jobId,
                self::DELAY => $delay,
            ],
            new Some($cause),
        );
    }

    /**
     * The failure the command or event of the line ended with.
     */
    public static function refusal(string $class, int $line): self
    {
        return new self(
            0,
            CarbonImmutable::now(),
            RecordedType::Refusal,
            $class,
            [],
            new Some($line),
        );
    }

    /**
     * A command that was done again.
     *
     * @param  string  $class
     * @param  Option<int>  $command  the number of its line; none for one that is passed over
     * @param  int  $tries  how often it was done in all
     * @param  list<int>  $undone  the numbers of the lines of the tries that were rolled back
     * @return self
     */
    public static function doneAgain(string $class, Option $command, int $tries, array $undone): self
    {
        return new self(0, CarbonImmutable::now(), RecordedType::DoneAgain, $class, [
            self::TRIES => $tries,
            self::UNDONE => $undone,
        ], $command);
    }

    /**
     * The numbers of the lines that were rolled back; none for a line of anything but a command done again.
     *
     * @return list<int>
     */
    public function undone(): array
    {
        return $this->values[self::UNDONE] ?? [];
    }

    /**
     * The last line of a recording.
     *
     * @param  int  $number
     * @param  array<int, string>  $cutOff  the class of each step whose chain still ran, by its number
     * @return self
     */
    public static function end(int $number, array $cutOff): self
    {
        $values = [self::CUT_OFF => $cutOff];

        return new self($number, CarbonImmutable::now(), RecordedType::End, Recording::class, $values);
    }

    /**
     * The numbers of the steps whose chain was cut off, as the last line names them.
     *
     * @return list<int>
     */
    public function cutOff(): array
    {
        return array_map(intval(...), array_keys($this->values[self::CUT_OFF]));
    }

    /**
     * The id of the job it is about.
     */
    public function jobId(): string
    {
        return $this->values[self::JOB_ID];
    }

    /**
     * The seconds before a worker may take the job.
     */
    public function delay(): int
    {
        return $this->values[self::DELAY];
    }

    /**
     * The same line with its place.
     */
    public function withNumber(int $number): self
    {
        return clone ($this, ['number' => $number]);
    }

    /**
     * Whether it is a step from outside: nothing recorded led to it.
     */
    public function isStep(): bool
    {
        return $this->cause->isEmpty() && $this->type !== RecordedType::DoneAgain;
    }
}
