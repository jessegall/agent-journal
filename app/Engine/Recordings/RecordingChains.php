<?php

declare(strict_types=1);

namespace App\Engine\Recordings;

use App\Engine\Recordings\Data\RecordedMessageData;
use App\Engine\Recordings\Enums\RecordedType;
use Carbon\CarbonImmutable;

/**
 * Which chains stand in a recording and what still runs of each: its step, and the jobs it queued.
 */
final class RecordingChains
{
    /**
     * What stands for the work of the step itself among what still runs.
     */
    private const string STEP = 'step';

    /**
     * The number of the step each line follows from.
     *
     * @var array<int, int>
     */
    private array $stepOf = [];

    /**
     * The class of each step, by its number.
     *
     * @var array<int, string>
     */
    private array $classes = [];

    /**
     * When each part that still runs can begin, by the number of its step.
     *
     * @var array<int, array<string, CarbonImmutable>>
     */
    private array $running = [];

    /**
     * The step each queued job follows from, by the id of the job.
     *
     * @var array<string, int>
     */
    private array $jobs = [];

    /**
     * Whether a step from outside still starts a chain.
     */
    private bool $isOpen = true;

    /**
     * Lets no new chain start; those that run go on.
     */
    public function close(): void
    {
        $this->isOpen = false;
    }

    /**
     * Follows the line, and says whether it belongs in the file: not when it only says how far a chain is, nor when its
     * chain is not in the recording.
     */
    public function accepts(RecordedMessageData $line): bool
    {
        if ($line->type->isProgress()) {
            $this->follow($line);

            return false;
        }

        if ($line->type === RecordedType::DoneAgain) {
            return $this->holdsOneOf([...$line->cause, ...$line->undone()]);
        }

        if ($line->isStep()) {
            return $this->hasStarted($line);
        }

        $cause = $line->cause->get();

        if (! isset($this->stepOf[$cause])) {
            return false;
        }

        $this->stepOf[$line->number] = $this->stepOf[$cause];

        return true;
    }

    /**
     * Whether a part of a chain still runs that can begin before the time.
     */
    public function runUntil(CarbonImmutable $time): bool
    {
        return array_any(
            $this->running,
            static fn (array $parts): bool => array_any(
                $parts,
                static fn (CarbonImmutable $begins): bool => $begins->lessThan($time),
            ),
        );
    }

    /**
     * The class of each step whose chain still runs, by its number.
     *
     * @return array<int, string>
     */
    public function unfinished(): array
    {
        return array_intersect_key($this->classes, array_filter($this->running));
    }

    /**
     * Whether one of the lines stands in the recording.
     *
     * @param  list<int>  $numbers
     * @return bool
     */
    private function holdsOneOf(array $numbers): bool
    {
        return array_any($numbers, fn (int $number): bool => isset($this->stepOf[$number]));
    }

    /**
     * Whether the step started a chain.
     */
    private function hasStarted(RecordedMessageData $step): bool
    {
        if (! $this->isOpen) {
            return false;
        }

        $this->stepOf[$step->number] = $step->number;

        $this->classes[$step->number] = $step->class;

        $this->running[$step->number] = [self::STEP => $step->recordedAt];

        return true;
    }

    /**
     * Notes what began or ended of a chain; nothing of one that is not in the recording.
     */
    private function follow(RecordedMessageData $line): void
    {
        $cause = $line->cause->getOrElse(0);

        if (! isset($this->stepOf[$cause])) {
            return;
        }

        $step = $this->stepOf[$cause];

        match ($line->type) {
            RecordedType::StepEnded => $this->end($step, self::STEP),
            RecordedType::JobQueued => $this->await($step, $line),
            RecordedType::JobEnded => $this->endJob($line->jobId()),
            default => null,
        };
    }

    /**
     * Notes that the chain goes on in a job.
     */
    private function await(int $step, RecordedMessageData $line): void
    {
        $this->jobs[$line->jobId()] = $step;

        $this->running[$step][$line->jobId()] = $line->recordedAt->addSeconds($line->delay());
    }

    /**
     * Notes the end of a job; nothing for one that was queued before the recording.
     */
    private function endJob(string $jobId): void
    {
        if (isset($this->jobs[$jobId])) {
            $this->end($this->jobs[$jobId], $jobId);
        }
    }

    /**
     * Takes the part from what still runs of the chain.
     */
    private function end(int $step, string $part): void
    {
        unset($this->running[$step][$part]);
    }
}
