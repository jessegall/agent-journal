<?php

declare(strict_types=1);

namespace App\Engine\Recordings;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\TakesWaitingWork;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Bus\Contracts\MessageRecorder;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Recordings\Contracts\RecordedLines;
use App\Engine\Recordings\Data\RecordedMessageData;
use App\Engine\Recordings\Dto\Recording;
use App\Engine\Recordings\Enums\RecordedType;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Queue\ShouldQueue;
use Override;
use Throwable;
use WeakMap;

/**
 * Adds each command and event to the recording before its work begins, with the line that led to it.
 */
final class RunningRecorder implements MessageRecorder
{
    /**
     * The command that collected each message still to be sent.
     *
     * @var WeakMap<BusMessage, Option<int>>
     */
    private readonly WeakMap $collectedBy;

    /**
     * The tries of each command with a transaction of its own that runs now, the innermost last.
     *
     * @var list<CommandTries>
     */
    private array $tries = [];

    /**
     * Whether a line could not be added, after which this request or job adds no other.
     */
    private bool $hasFailed = false;

    public function __construct(
        private readonly Recording $recording,
        private readonly RecordedLines $lines,
        private readonly RecordedValues $values,
        private readonly RecordedCause $cause,
        private readonly CurrentActor $current,
        private readonly ReflectorFactory $reflectors,
    ) {
        $this->collectedBy = new WeakMap();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collected(BusMessage $message): void
    {
        $this->collectedBy[$message] = $this->cause->current($this->recording->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function during(BusMessage $message, Closure $work): mixed
    {
        if ($message instanceof Job || $message instanceof ShouldQueue) {
            return $this->cause->during($this->recording->id, $work, $this->causeOf($message));
        }

        if ($this->hasStopped()) {
            return $work();
        }

        if (! $message instanceof Command) {
            return $this->record($message, $work);
        }

        $tries = new CommandTries();

        $this->tries[] = $tries;

        return $this->record($message, $work, new Some($tries));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function duringPart(Command $command, Closure $work): mixed
    {
        if ($this->hasStopped()) {
            return $work();
        }

        return $this->record($command, $work);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function doneAgain(): void
    {
        foreach (Option::fromValue(array_last($this->tries)) as $running) {
            $running->beginNext();
        }
    }

    /**
     * Adds the line of the message and does its work, and then says how that ended.
     *
     * @template TResult
     *
     * @param  BusMessage  $message
     * @param  Closure(): TResult  $work
     * @param  Option<CommandTries>  $own  the tries of a command with a transaction of its own
     * @return TResult
     */
    private function record(BusMessage $message, Closure $work, Option $own = new None()): mixed
    {
        $cause = $this->causeOf($message);
        $number = $this->isPassedOver($message) ? new None() : $this->addWithin($message, $cause, $own);
        $follow = $number->isEmpty() ? $cause : $number;
        $refusals = [];

        try {
            return $this->cause->during($this->recording->id, $work, $follow);
        } catch (Throwable $failure) {
            foreach ($number as $line) {
                $refusals[] = RecordedMessageData::refusal($failure::class, $line);
            }

            throw $failure;
        } finally {
            $this->end($message, $refusals, $number, $own);

            if ($cause->isEmpty()) {
                $this->noteAfter(RecordedType::StepEnded, $message::class, number: $number);
            }
        }
    }

    /**
     * The line the message came from; none for a step from outside.
     *
     * @param  BusMessage  $message
     * @return Option<int>
     */
    private function causeOf(BusMessage $message): Option
    {
        return $this->collectedBy[$message] ?? $this->cause->current($this->recording->id);
    }

    /**
     * Adds the line of the message, as part of the try of the command it runs in.
     *
     * @param  BusMessage  $message
     * @param  Option<int>  $cause
     * @param  Option<CommandTries>  $own
     * @return Option<int>
     */
    private function addWithin(BusMessage $message, Option $cause = new None(), Option $own = new None()): Option
    {
        $number = $this->add(fn (): RecordedMessageData => $this->lineOf($message, $cause));

        if ($own->isEmpty()) {
            foreach ($number as $line) {
                array_last($this->tries)?->addLine($line);
            }
        }

        return $number;
    }

    /**
     * Adds how the work ended. A failure inside the transaction of another command waits for the end of that one, as
     * the bus may still do it again.
     *
     * @param  BusMessage  $message
     * @param  list<RecordedMessageData>  $refusals
     * @param  Option<int>  $number
     * @param  Option<CommandTries>  $own
     */
    private function end(
        BusMessage $message,
        array $refusals,
        Option $number = new None(),
        Option $own = new None(),
    ): void
    {
        $around = array_last($this->tries);

        if ($own->isEmpty() && $around !== null) {
            array_map($around->addRefusal(...), $refusals);

            return;
        }

        foreach ($own as $tries) {
            array_pop($this->tries);

            $refusals = [...$tries->refusals, ...$refusals];

            if ($tries->count > 1) {
                $this->add(static fn (): RecordedMessageData => RecordedMessageData::doneAgain(
                    $message::class,
                    $number,
                    $tries->count,
                    $tries->undone,
                ));
            }
        }

        foreach ($refusals as $refusal) {
            $this->add(static fn (): RecordedMessageData => $refusal);
        }
    }

    /**
     * Notes how far the chain that runs now is; nothing for work that follows from no recorded step.
     *
     * @param  RecordedType  $type
     * @param  string  $class
     * @param  string  $jobId
     * @param  int  $delay  the seconds before a worker may take the job
     */
    public function note(RecordedType $type, string $class, string $jobId, int $delay = 0): void
    {
        $number = $this->cause->current($this->recording->id);

        $this->noteAfter($type, $class, $jobId, $delay, $number);
    }

    /**
     * Notes how far the chain of the line is.
     *
     * @param  RecordedType  $type
     * @param  string  $class
     * @param  string  $jobId
     * @param  int  $delay
     * @param  Option<int>  $number
     */
    private function noteAfter(
        RecordedType $type,
        string $class,
        string $jobId = '',
        int $delay = 0,
        Option $number = new None(),
    ): void {
        foreach ($number as $cause) {
            $this->add(static fn (): RecordedMessageData => RecordedMessageData::progress(
                $type,
                $class,
                $cause,
                $jobId,
                $delay,
            ));
        }
    }

    /**
     * Whether nothing is written any more: the time is over, or a line could not be added.
     */
    private function hasStopped(): bool
    {
        return $this->hasFailed || $this->recording->isOver();
    }

    /**
     * Whether nothing is written of the message, as it only takes what waits.
     */
    private function isPassedOver(BusMessage $message): bool
    {
        return $this->reflectors->make($message)->hasAttribute(TakesWaitingWork::class);
    }

    /**
     * Adds the line and gives its number. A failure is reported once and ends the recording of this request, as the
     * work itself goes on.
     *
     * @param  Closure(): RecordedMessageData  $line
     * @return Option<int>
     */
    private function add(Closure $line): Option
    {
        if ($this->hasFailed) {
            return new None();
        }

        try {
            return new Some($this->lines->add($this->recording->id, $line()));
        } catch (Throwable $failure) {
            $this->hasFailed = true;

            report($failure);

            return new None();
        }
    }

    /**
     * The line of the command or event.
     *
     * @param  BusMessage  $message
     * @param  Option<int>  $cause
     * @return RecordedMessageData
     */
    private function lineOf(BusMessage $message, Option $cause = new None()): RecordedMessageData
    {
        $type = $message instanceof Command ? RecordedType::Command : RecordedType::Event;
        $values = $this->values->of($message);
        $isPlayable = $cause->isEmpty() && ! RecordedValues::holdSecret($values);
        $stored = $isPlayable ? self::storedFormOf($message) : new None();

        return new RecordedMessageData(
            0,
            CarbonImmutable::now(),
            $type,
            $message::class,
            $values,
            $cause,
            $this->current->actingId(),
            $stored,
        );
    }

    /**
     * The step as PHP stores it, to be played again; none for one it cannot store as text.
     *
     * @param  BusMessage  $message
     * @return Option<string>
     */
    private static function storedFormOf(BusMessage $message): Option
    {
        try {
            $stored = serialize($message);
        } catch (Throwable) {
            return new None();
        }

        return Option::when(mb_check_encoding($stored, 'UTF-8'), $stored);
    }
}
