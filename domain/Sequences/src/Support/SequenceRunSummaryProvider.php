<?php

declare(strict_types=1);

namespace Domain\Sequences\Support;

use App\Http\Navigation\Enums\Icon;
use App\Processes\Enums\Tone;
use App\Projects\Dtos\ProjectOwner;
use App\Records\Contracts\SummaryProvider;
use App\Records\Dtos\RecordStanding;
use App\Records\Dtos\RecordSummary;
use App\Records\Dtos\SummaryLine;
use App\Records\Dtos\SummaryPeriod;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;
use Domain\Sequences\Enums\SequenceRunStatus;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\SequenceRunResolver;

/**
 * Sequence runs as the chat lines show them: the name, how long the run has run, frozen at its end, and each step
 * with whether it is done, runs now or waits. One run is read by its id, a batch in one query.
 */
final readonly class SequenceRunSummaryProvider implements SummaryProvider
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SequenceRunResolver $run,

    ) {}

    public function icon(): Icon
    {
        return Icon::Sequence;
    }

    public function requireReadable(string $id): RecordSummary
    {
        $unavailable = RecordUnavailable::forModel(SequenceRun::class, $id);
        $run = $this->run->forAnyoneWithId($id)->refusing($unavailable)->one()->resolve();

        return self::summary($run);
    }

    /**
     * A sequence run is its runner's and of no project, so it is Global.
     */
    public function ownerOf(string $id): ProjectOwner
    {
        return ProjectOwner::global();
    }

    public function visibleSummaries(array $ids): array
    {
        $runs = $this->run->forAnyoneAmong($ids)->many()->resolve();

        return array_values($runs->map(self::summary(...))->all());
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
