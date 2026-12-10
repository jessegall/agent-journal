<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\FinishSegmentRun;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Commands\MarkSegmentRunCapture\MarkSegmentRunCaptureCommand;
use App\Deprecated\Processes\Enums\CaptureStatus;
use App\Deprecated\Processes\ManifestValidator;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Processes\Commands\FinishSegmentRun\FinishSegmentRunCommand;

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
