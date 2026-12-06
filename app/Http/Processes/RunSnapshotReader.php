<?php

declare(strict_types=1);

namespace App\Http\Processes;

use App\Bus\Contracts\ResultReceiptGate;
use App\Processes\Data\RunSnapshotData;
use App\Processes\Data\SegmentSnapshotData;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\OutputAssessmentResolver;
use App\Resolvers\Processes\ReaderPositionResolver;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The snapshot of one run of the selected project that the caller may see: every segment with its lifecycle,
 * capture, live reading, latest assessment and receipt kept apart, and the run's last update number.
 */
final readonly class RunSnapshotReader
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private OutputAssessmentResolver $assessment,

        #[Resolver]
        private ReaderPositionResolver $position,

        // ----------[ Dependencies ]----------

        private ActivityProjection $activity,
        private ResultReceiptGate $receipts,

    ) {}

    /**
     * Whether the run is one of the selected project that the caller may see.
     */
    public function canSee(string $runId): bool
    {
        return $this->visibleRuns()->whereKey($runId)->exists();
    }

    public function snapshot(string $runId): RunSnapshotData
    {
        $run = $this->visibleRuns()->whereKey($runId)->firstOr(fn () => throw new NotFoundHttpException());

        $segments = $run->segments()->bySyntaxNodeThenAttempt()->limit(ProcessRun::SEGMENT_LIMIT)->get();

        return RunSnapshotData::from([
            'runId' => $run->id,
            'sequence' => $run->update_sequence,
            'mode' => $run->mode->value,
            'lifecycle' => $run->lifecycle->value,
            'isRunning' => ! $run->lifecycle->isFinal(),
            'segments' => array_values($segments->map(fn (SegmentRun $segment) => $this->segmentOf($segment))->all()),
        ]);
    }

    /**
     * @return Builder<ProcessRun>
     */
    private function visibleRuns(): Builder
    {
        return ProcessRun::query()->forActor();
    }

    private function segmentOf(SegmentRun $segment): SegmentSnapshotData
    {
        $activity = $this->activity->ofSegment($segment);

        $position = $this->position->liveForSegment($segment->id)->optional()->resolve()->getOrElse(null);

        $result = $this->assessment->latestFor($segment)->optional()->resolve()->getOrElse(null);
        $receipt = $this->receipts->forSegment($segment->id);
        $receipt = $receipt->isDefined() ? $receipt->get()->receiptId : null;

        return SegmentSnapshotData::of($segment, $activity, $position, $result, $receipt);
    }
}
