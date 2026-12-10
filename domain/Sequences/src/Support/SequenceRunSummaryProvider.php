<?php

declare(strict_types=1);

namespace Domain\Sequences\Support;

use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Processes\Enums\Tone;
use App\Deprecated\Records\Contracts\SummaryProvider;
use App\Deprecated\Records\Dtos\RecordStanding;
use App\Deprecated\Records\Dtos\RecordSummary;
use App\Deprecated\Records\Dtos\SummaryLine;
use App\Deprecated\Records\Dtos\SummaryPeriod;
use App\Deprecated\Records\Exceptions\RecordUnavailable;
use App\Deprecated\Support\IdList;
use Carbon\CarbonImmutable;
use Domain\Sequences\Enums\SequenceRunStatus;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\SequenceRunResolver;

/**
 * Sequence runs as the chat lines show them: the name, how long the run has run, frozen at its end, and each step
 * with whether it is done, runs now or waits. One run is read by its id, a batch in one query.
 *
 * @deprecated
 */
final readonly class SequenceRunSummaryProvider implements SummaryProvider
{
    public function icon(): Icon
    {
        return Icon::Sequence;
    }

    public function requireReadable(string $id): RecordSummary
    {
        $summaries = $this->visibleSummaries($id);

        if ($summaries === []) {
            throw RecordUnavailable::forModel(SequenceRun::class, $id);
        }

        return $summaries[0];
    }

    public function visibleSummaries(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $runs = SequenceRunResolver::collection($flatIds)->acrossActors()->ignoringMissing()->resolve();

        return [...$runs->map(self::summary(...))];
    }

    private static function summary(SequenceRun $run): RecordSummary
    {
        $indexes = array_keys($run->steps);

        $steps = array_map(
            fn (string $step, int $index) => self::stepLineOf($run, $step, $index),
            $run->steps,
            $indexes,
        );

        $started = CarbonImmutable::instance($run->created_at ?? CarbonImmutable::now());
        $ended = self::ended($run, $started);

        return new RecordSummary($run->id, $run->name, lines: $steps, period: new SummaryPeriod($started, $ended));
    }

    private static function stepLineOf(SequenceRun $run, string $step, int $index): SummaryLine
    {
        $standing = self::standing($run, $index + 1);

        return new SummaryLine("step-{$index}", ($index + 1).' · '.$step, $standing);
    }

    /**
     * Where a step stands: done, running now, or waiting for its turn.
     */
    private static function standing(SequenceRun $run, int $step): RecordStanding
    {
        $isDone = $step < $run->current_step || $run->status === SequenceRunStatus::Finished;
        $isRunning = $step === $run->current_step && $run->status->needsWork();

        return match (true) {
            $isDone => new RecordStanding('Done', Tone::Muted),
            $isRunning => new RecordStanding('Running', Tone::Note),
            default => new RecordStanding('Waiting', Tone::Neutral),
        };
    }

    private static function ended(SequenceRun $run, CarbonImmutable $started): CarbonImmutable|null
    {
        if ($run->status->needsWork()) {
            return null;
        }

        return CarbonImmutable::instance($run->updated_at ?? $started);
    }
}
