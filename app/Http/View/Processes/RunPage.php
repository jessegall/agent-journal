<?php

declare(strict_types=1);

namespace App\Http\View\Processes;

use App\Models\Runs\OutputAssessment;
use App\Models\Runs\PartRun;
use App\Models\Runs\ProcessRun;
use App\Processes\Data\PartOutputData;
use App\Processes\Data\ProblemData;
use App\Processes\Data\RunWindowData;
use App\Processes\Resolvers\Support\RunSnapshotReader;
use App\Processes\StoredOutput;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One process run of the current project: its live snapshot, the tail of every stream of every part and the problems
 * of each part's latest assessment; none when the viewer cannot see the run.
 */
#[TypeScript]
final class RunPage extends Data
{
    private const int TAIL_LINES = 200;

    public readonly Lazy|RunWindowData|null $run;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(RunSnapshotReader::class)]
        public readonly RunSnapshotReader $snapshots,
        #[Hidden, FromContainer(StoredOutput::class)]
        public readonly StoredOutput $output,

        // ----------[ Input ]----------

        public readonly string $runId,
    ) {
        $this->run = Lazy::closure(fn () => $this->resolveRun());
    }

    // ----------[ Resolvers ]----------

    private function resolveRun(): RunWindowData|null
    {
        if (! $this->snapshots->canSee($this->runId)) {
            return null;
        }

        $snapshot = $this->snapshots->snapshot($this->runId);
        $run = ProcessRun::query()->forActor()->whereKey($snapshot->runId)->firstOrFail();
        $parts = $run->parts()->limit(ProcessRun::PART_LIMIT)->get();

        return new RunWindowData(
            $snapshot,
            $parts->mapWithKeys(fn (PartRun $part) => [$part->id => $this->outputsOf($part)])->all(),
            $parts->mapWithKeys(fn (PartRun $part) => [$part->id => $this->problemsOf($part)])->all(),
            $run->stop_reason,
        );
    }

    /**
     * @return list<PartOutputData>
     */
    private function outputsOf(PartRun $part): array
    {
        $outputs = [];

        foreach ($part->recordedStreams() as $stream) {
            $tail = $this->output->tail($part, $stream, self::TAIL_LINES);
            $outputs[] = new PartOutputData($stream->value, $tail['before'], $tail['end'], $tail['text']);
        }

        return $outputs;
    }

    /**
     * @return list<ProblemData>
     */
    private function problemsOf(PartRun $part): array
    {
        $result = OutputAssessment::findLatestOf($part);

        if ($result === null) {
            return [];
        }

        return array_map(ProblemData::fromProblem(...), $result->problems->items());
    }
}
