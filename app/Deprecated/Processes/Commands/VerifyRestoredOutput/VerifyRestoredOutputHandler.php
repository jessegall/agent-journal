<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\VerifyRestoredOutput;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Commands\MarkSegmentRunCapture\MarkSegmentRunCaptureCommand;
use App\Deprecated\Processes\Data\RestoredCaptureState;
use App\Deprecated\Processes\Data\SegmentCapture;
use App\Deprecated\Processes\ManifestValidator;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use Generator;
use App\Deprecated\Processes\Commands\VerifyRestoredOutput\VerifyRestoredOutputCommand;

/**
 * @deprecated
 */
#[Atomic]

/**
 * Sets each segment's capture from its manifest as the disk holds it now: complete only when every chunk is there with
 * its original digest, otherwise incomplete or corrupt; nothing is made up.
 */
final readonly class VerifyRestoredOutputHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private ManifestValidator $manifests,

    ) {}

    /**
     * @return Generator<int, MarkSegmentRunCaptureCommand, mixed, RestoredCaptureState>
     */
    public function handle(VerifyRestoredOutputCommand $command): Generator
    {
        $run = $this->run->acrossActors()->acrossProjects()->byId($command->runId)->resolve();

        $captures = [];

        foreach ($run->segmentsAtMost(ProcessRun::SEGMENT_LIMIT) as $segment) {
            $resource = $segment->load('chunks')->asResource();
            $capture = $this->manifests->stateOf($resource, $resource->chunks);

            yield new MarkSegmentRunCaptureCommand($segment->process_run_id, $segment->id, $capture);

            $captures[] = new SegmentCapture($segment->id, $capture);
        }

        return new RestoredCaptureState($captures);
    }
}
