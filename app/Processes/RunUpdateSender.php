<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Data\SegmentProjection;
use App\Processes\Events\RunChanged;
use App\Processes\Models\OutputAssessment;
use App\Processes\Models\ReaderPosition;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\OutputAssessmentResolver;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Resolvers\Processes\ReaderPositionResolver;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends a run's live updates: a segment that changes often sends at most one a second, while a segment's end or a new assessment is
 * sent at once. Every update sent takes the run's next number.
 */
final readonly class RunUpdateSender
{
    private const int UPDATE_INTERVAL_SECONDS = 1;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProcessRunResolver $run,

        #[Resolver]
        private OutputAssessmentResolver $assessment,

        #[Resolver]
        private ReaderPositionResolver $position,

        // ----------[ Dependencies ]----------

        private Dispatcher $events,
        private Repository $cache,

    ) {}

    /**
     * New output was read: sent unless an update of this run went out within the last second.
     */
    public function progressed(SegmentRun $segment): void
    {
        if ($this->cache->add("process-run-update:{$segment->process_run_id}", true, self::UPDATE_INTERVAL_SECONDS)) {
            $this->send($segment);
        }
    }

    /**
     * A segment ended or got a new assessment: sent at once.
     */
    public function settled(SegmentRun $segment): void
    {
        $this->send($segment);
    }

    private function send(SegmentRun $segment): void
    {
        $run = $this->run->forAnyoneWithId($segment->process_run_id)->one()->resolve();
        $position = $this->position->newestForSegment($segment->id)->optional()->resolve();
        $result = $this->assessment->latestFor($segment)->optional()->resolve();
        $revisionId = $position->map(static fn (ReaderPosition $read) => $read->reader_revision_id);
        $readerRevisionId = $revisionId->getOrElse('');
        $resultId = $result->map(static fn (OutputAssessment $latest) => $latest->id)->getOrElse('');
        $offsets = $position->map(static fn (ReaderPosition $newest) => $newest->checkpoint->offsets)->getOrElse([]);

        $projection = new SegmentProjection($segment->id, $readerRevisionId, $resultId, $offsets);

        $this->events->dispatch(new RunChanged($run->id, $run->nextUpdate(), [$projection]));
    }
}
