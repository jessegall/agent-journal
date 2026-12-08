<?php

declare(strict_types=1);

namespace App\Http\Pages\Run\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Processes\RunSnapshotReader;
use App\Http\Requests\Processes\RunPageRequest;
use App\Processes\Data\ProblemData;
use App\Processes\Data\RunWindowData;
use App\Processes\Data\SegmentOutputData;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Processes\StoredOutput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Optional;

/**
 * The run the run page names: its live snapshot, the tail of every stream of every segment and the problems of each
 * segment's latest assessment; none when the viewer cannot see the run.
 *
 * @extends PageDataResolver<RunWindowData|Optional>
 */
#[Scoped]
final class RunWindowDataResolver extends PageDataResolver
{
    private const int TAIL_LINES = 200;

    /**
     * The most segments the run's window shows.
     */
    private const int SHOWN_SEGMENT_LIMIT = 20;

    /**
     * The most output text the whole window shows; the segments past it show their counts without text.
     */
    private const int SHOWN_BYTE_LIMIT = 65_536;

    public function __construct(
        private readonly RunSnapshotReader $snapshots,
        private readonly StoredOutput $output,
        private readonly RunPageRequest $request,
    ) {}

    protected function resolveValue(): RunWindowData|Optional
    {
        $runId = $this->request->runId();

        if (! $this->snapshots->canSee($runId)) {
            return Optional::create();
        }

        $snapshot = $this->snapshots->snapshot($runId);
        $run = ProcessRun::query()->forActor()->whereKey($snapshot->runId)->firstOrFail();
        $segments = $run->segmentsAtMost(self::SHOWN_SEGMENT_LIMIT);
        $segmentOutputs = $this->outputsBySegment($segments);

        $problems = $segments->mapWithKeys($this->problemsKeyedBySegment(...))->all();

        return new RunWindowData(
            $snapshot,
            $segmentOutputs,
            $problems,
            $run->stop_reason,
        );
    }

    /**
     * @return list<SegmentOutputData>
     */
    private function outputsOf(SegmentRun $segment): array
    {
        $outputs = [];

        foreach ($segment->recordedStreams() as $stream) {
            $tail = $this->output->tail($segment, $stream, self::TAIL_LINES);
            $outputs[] = new SegmentOutputData($stream->value, $tail['before'], $tail['end'], $tail['text']);
        }

        return $outputs;
    }

    /**
     * @return array<string, list<ProblemData>>
     */
    private function problemsKeyedBySegment(SegmentRun $segment): array
    {
        return [$segment->id => $this->problemsOf($segment)];
    }

    /**
     * @return list<ProblemData>
     */
    private function problemsOf(SegmentRun $segment): array
    {
        $found = $segment->currentAssessment();

        if ($found->isEmpty()) {
            return [];
        }

        $result = $found->get();

        return array_map(ProblemData::fromProblem(...), $result->problems->items());
    }

    /**
     * @return list<SegmentOutputData>
     */
    private function outputs(int $budget, SegmentRun $segment): array
    {
        if ($this->hasNoReadBudget($budget)) {
            return [];
        }

        return $this->outputsOf($segment);
    }

    /**
     * @param  Collection<int, SegmentRun>  $segments
     * @return array<string, list<SegmentOutputData>>
     */
    private function outputsBySegment(Collection $segments): array
    {
        $budget = self::SHOWN_BYTE_LIMIT;

        $segmentOutputs = [];

        // Each segment's outputs spend what is left of the one byte budget, so the segments are read in turn.
        foreach ($segments as $segment) {
            $outputs = $this->outputs($budget, $segment);
            $lengths = array_map(fn (SegmentOutputData $output) => strlen($output->text), $outputs);
            $budget -= array_sum($lengths);
            $segmentOutputs[$segment->id] = $outputs;
        }

        return $segmentOutputs;
    }

    private function hasNoReadBudget(int $budget): bool
    {
        return $budget <= 0;
    }
}
