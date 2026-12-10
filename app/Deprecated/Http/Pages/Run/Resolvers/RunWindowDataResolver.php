<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Run\Resolvers;

use App\Deprecated\Bus\Contracts\ResultReceiptGate;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Processes\ActivityProjection;
use App\Deprecated\Http\Requests\Processes\RunPageRequest;
use App\Deprecated\Processes\Data\ProblemData;
use App\Deprecated\Processes\Data\RunSnapshotData;
use App\Deprecated\Processes\Data\RunWindowData;
use App\Deprecated\Processes\Data\SegmentOutputData;
use App\Deprecated\Processes\Data\SegmentSnapshotData;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Processes\StoredOutput;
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
        private readonly ActivityProjection $activity,
        private readonly ResultReceiptGate $receipts,
        private readonly StoredOutput $output,
        private readonly RunPageRequest $request,
    ) {}

    protected function resolveValue(): RunWindowData|Optional
    {
        $runId = $this->request->runId();

        $visible = ProcessRun::query()->forActor()->whereKey($runId)->first();

        if ($visible === null) {
            return Optional::create();
        }

        $run = $visible;
        $snapshot = $this->snapshotOf($run);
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
     * The run as the window shows it: its state and its segments in syntax order, at most the run's segment limit.
     */
    private function snapshotOf(ProcessRun $run): RunSnapshotData
    {
        $segments = $run->segments()->bySyntaxNodeThenAttempt()->limit(ProcessRun::SEGMENT_LIMIT)->get();

        $resource = $run->asResource();
        $lifecycle = $resource->runStatus->lifecycle;

        return RunSnapshotData::from([
            'runId' => $resource->recordMetadata->id,
            'sequence' => $resource->updateSequence,
            'mode' => $resource->mode->value,
            'lifecycle' => $lifecycle->value,
            'isRunning' => ! $lifecycle->isFinal(),
            'segments' => array_values($segments->map($this->segmentOf(...))->all()),
        ]);
    }

    private function segmentOf(SegmentRun $segment): SegmentSnapshotData
    {
        $activity = $this->activity->ofSegment($segment);
        $position = $segment->live_position->getOrElse(null);
        $result = $segment->currentAssessment()->getOrElse(null);
        $receipt = $this->receipts->forSegment($segment->process_run_id, $segment->id);
        $receiptId = $receipt->isDefined() ? $receipt->get()->receiptId : null;

        return SegmentSnapshotData::of($segment, $activity, $position, $result, $receiptId);
    }

    /**
     * @return list<SegmentOutputData>
     */
    private function outputsOf(SegmentRun $segment): array
    {
        $outputs = [];

        foreach ($segment->recordedStreams() as $stream) {
            $window = $segment->outputTailWindow($stream);
            $tail = $this->output->lastLinesOf($window, self::TAIL_LINES);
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
