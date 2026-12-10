<?php

declare(strict_types=1);

namespace App\Processes\Commands\FinishSegmentRun;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\MarkSegmentRunCapture\MarkSegmentRunCaptureCommand;
use App\Processes\Enums\CaptureStatus;
use App\Processes\ManifestValidator;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * @deprecated
 */
#[Atomic]

/**
 * Finishes the segment's process and draining, then marks its capture from the chunks it stored.
 */
final readonly class FinishSegmentRunHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private ManifestValidator $manifests,

    ) {}

    /**
     * @return Generator<int, MarkSegmentRunCaptureCommand, mixed, void>
     */
    public function handle(FinishSegmentRunCommand $command): Generator
    {
        $segment = $this->run->acrossActors()->acrossProjects()->byId($command->processRunId)->resolve()->getSegmentRun($command->segmentRunId);

        $segment->finishProcess($command->end);
        $segment->finishDraining();

        $capture = $this->captureOf($segment, $command->isDrained);

        yield new MarkSegmentRunCaptureCommand($command->processRunId, $segment->id, $capture);
    }

    /**
     * How complete the segment's capture is: incomplete when its output did not drain.
     */
    private function captureOf(SegmentRun $segment, bool $isDrained): CaptureStatus
    {
        if (! $isDrained) {
            return CaptureStatus::Incomplete;
        }

        $resource = $segment->load('chunks')->asResource();

        return $this->manifests->stateOf($resource, $resource->chunks);
    }
}
