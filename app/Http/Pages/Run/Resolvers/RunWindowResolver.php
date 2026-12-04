<?php

declare(strict_types=1);

namespace App\Http\Pages\Run\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Processes\RunPageRequest;
use App\Processes\Data\PartOutputData;
use App\Processes\Data\ProblemData;
use App\Processes\Data\RunWindowData;
use App\Processes\Models\OutputAssessment;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use App\Processes\Repositories\Support\RunSnapshotReader;
use App\Processes\StoredOutput;
use Spatie\LaravelData\Optional;

/**
 * The run the run page names: its live snapshot, the tail of every stream of every part and the problems of each
 * part's latest assessment; none when the viewer cannot see the run.
 *
 * @extends Resolver<RunWindowData|Optional>
 */
final class RunWindowResolver extends Resolver
{
    private const int TAIL_LINES = 200;

    /**
     * The most parts the run's window shows.
     */
    private const int SHOWN_PART_LIMIT = 20;

    /**
     * The most output text the whole window shows; the parts past it show their counts without text.
     */
    private const int SHOWN_BYTE_LIMIT = 65_536;

    public function __construct(
        private readonly RunSnapshotReader $snapshots,
        private readonly StoredOutput $output,
        private readonly RunPageRequest $request,
    ) {}

    public function resolve(): RunWindowData|Optional
    {
        $runId = $this->request->runId();

        if (! $this->snapshots->canSee($runId)) {
            return Optional::create();
        }

        $snapshot = $this->snapshots->snapshot($runId);
        $run = ProcessRun::query()->forActor()->whereKey($snapshot->runId)->firstOrFail();
        $parts = $run->parts()->limit(self::SHOWN_PART_LIMIT)->get();
        $budget = self::SHOWN_BYTE_LIMIT;

        $partOutputs = [];

        // Each part's outputs spend what is left of the one byte budget, so the parts are read in turn.
        foreach ($parts as $part) {
            $outputs = $this->outputs($budget, $part);
            $budget -= array_sum(array_map(fn (PartOutputData $output) => strlen($output->text), $outputs));
            $partOutputs[$part->id] = $outputs;
        }

        $problems = $parts->mapWithKeys(fn (PartRun $part) => [$part->id => $this->problemsOf($part)])->all();

        return new RunWindowData(
            $snapshot,
            $partOutputs,
            $problems,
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

    /**
     * @return list<PartOutputData>
     */
    private function outputs(int $budget, PartRun $part): array
    {
        if ($budget <= 0) {
            return [];
        }

        return $this->outputsOf($part);
    }
}
