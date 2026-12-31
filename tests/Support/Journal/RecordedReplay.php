<?php

declare(strict_types=1);

namespace Tests\Support\Journal;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalActor;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Recordings\Data\RecordedMessageData;
use App\Engine\Recordings\Enums\RecordedType;
use Closure;
use Illuminate\Container\Container;
use InvalidArgumentException;
use PHPUnit\Framework\Assert;

/**
 * Plays a recorded run in a test. Each record a step makes gets another id than in the recording, which the steps after
 * it then name.
 */
final class RecordedReplay
{
    /**
     * The id in the test by the recorded id.
     *
     * @var array<string, string>
     */
    private array $ids;

    /**
     * How many lines were played before each step, by its recorded number.
     *
     * @var array<int, int>
     */
    private array $starts = [];

    /**
     * @var array<int, RecordedChains>
     */
    private readonly array $recorded;

    public function __construct(private readonly RecordedRun $run, private readonly MemoryRecordedLines $played)
    {
        $this->ids = $run->ids;
        $this->recorded = RecordedChains::byStep($run->lines);
    }

    /**
     * The steps for dispatched() of the journal, with the time that passed between them.
     *
     * @return array<string, mixed>
     */
    public function steps(): array
    {
        $steps = [];
        $before = $this->run->startedAt();

        foreach ($this->run->steps() as $step) {
            $seconds = (int) $before->diffInSeconds($step->recordedAt);

            if ($seconds > 0) {
                $steps["the time until line {$step->number}"] = Passes::seconds($seconds);
            }

            $steps["line {$step->number}, ".class_basename($step->class)] = $this->playing($step);

            $before = $step->recordedAt;
        }

        return $steps;
    }

    /**
     * Asserts that each step led to the chains it led to in the recording, and to no other, but for what a step that was
     * cut off would still have led to. With beginnings of class names it compares only what those classes did.
     */
    public function assertSameChains(string ...$beginnings): void
    {
        $beginnings = array_values($beginnings);

        $this->assertInRecording($beginnings);

        $allRecorded = RecordedChains::byStep($this->run->lines, $beginnings);
        $faults = [];

        foreach ($this->run->steps() as $step) {
            $recorded = $allRecorded[$step->number] ?? RecordedChains::together();
            $played = $this->playedIn($step->number, $beginnings);

            foreach ($recorded->without($played) as $chain) {
                $faults[] = "Line {$step->number}, not raised now: {$chain}";
            }

            if (in_array($step->number, $this->run->cutOff, true)) {
                continue;
            }

            foreach ($played->without($recorded) as $chain) {
                $faults[] = "Line {$step->number}, raised only now: {$chain}";
            }
        }

        Assert::assertSame([], $faults, "The run went another way than when it was recorded.\n".implode("\n", $faults));
    }

    /**
     * Fails for a beginning no class in the recording has, as with a typing error it would compare nothing.
     *
     * @param  list<string>  $beginnings
     */
    private function assertInRecording(array $beginnings): void
    {
        foreach ($beginnings as $beginning) {
            $isFound = array_any(
                $this->run->lines,
                static fn (RecordedMessageData $line): bool => $line->type !== RecordedType::Refusal
                    && str_starts_with($line->class, $beginning),
            );

            Assert::assertTrue($isFound, "No command or event in the recording begins with {$beginning}");
        }
    }

    /**
     * What takes the step once those before it are taken.
     *
     * @param  RecordedMessageData  $step
     * @return Closure(): mixed
     */
    private function playing(RecordedMessageData $step): Closure
    {
        return function () use ($step): mixed {
            $this->learnIds();

            $this->starts[$step->number] = count($this->played->added);

            $message = $this->messageOf($step);
            $happening = $this->refusalOf($step, $message);

            foreach ($step->actorId as $actorId) {
                if (JournalActor::hasId($actorId)) {
                    return $this->playAsJournal($message);
                }

                return new ActingAs($this->idOf($actorId, $step), $happening);
            }

            return $happening;
        };
    }

    /**
     * Learns the new ids of what the step before made.
     */
    private function learnIds(): void
    {
        $number = array_key_last($this->starts);

        if ($number !== null) {
            $this->ids += $this->recorded[$number]->idsIn($this->playedIn($number));
        }
    }

    /**
     * What was played for the step, or only what the classes with one of the beginnings did.
     *
     * @param  int  $number
     * @param  list<string>  $beginnings
     * @return RecordedChains
     */
    private function playedIn(int $number, array $beginnings = []): RecordedChains
    {
        $numbers = array_keys($this->starts);
        $next = $numbers[array_search($number, $numbers, true) + 1] ?? null;
        $end = $next === null ? count($this->played->added) : $this->starts[$next];
        $lines = array_slice($this->played->added, $this->starts[$number], $end - $this->starts[$number]);

        return RecordedChains::together(...RecordedChains::byStep($lines, $beginnings));
    }

    /**
     * The command or event of the step, with the ids of the test.
     */
    private function messageOf(RecordedMessageData $step): BusMessage
    {
        $stored = $step->stored->getOrThrow(new InvalidArgumentException(
            "Line {$step->number} ({$step->class}) cannot be played: it held a secret or a value that is not stored.",
        ));

        $message = unserialize(strtr($stored, $this->ids));

        if ($message instanceof BusMessage) {
            return $message;
        }

        throw new InvalidArgumentException("Line {$step->number}: {$step->class} is gone. Record the run again.");
    }

    /**
     * The step as one that has to be refused, when it was in the recording and raised nothing.
     */
    private function refusalOf(RecordedMessageData $step, BusMessage $message): BusMessage|Refused
    {
        $followed = array_filter(
            $this->run->lines,
            static fn (RecordedMessageData $line): bool => $line->cause->getOrElse(0) === $step->number,
        );

        $last = array_last($followed);

        if (count($followed) === 1 && $last->type === RecordedType::Refusal) {
            return new Refused($message, $last->class);
        }

        return $message;
    }

    /**
     * Takes the step as the journal itself, as whom nobody else may act.
     */
    private function playAsJournal(BusMessage $message): mixed
    {
        $container = Container::getInstance();

        return $container->make(CurrentActor::class)->actingAsJournal(
            static fn (): mixed => $container->make(CommandBus::class)->dispatch($message),
        );
    }

    /**
     * The id in the test of who took the step.
     */
    private function idOf(string $actorId, RecordedMessageData $step): string
    {
        return $this->ids[$actorId] ?? throw new InvalidArgumentException(
            "Line {$step->number} was done by {$actorId}, whom the test does not know. "
                ."Name them: \$run->with(['{$actorId}' => \$actor->actorId()]).",
        );
    }
}
