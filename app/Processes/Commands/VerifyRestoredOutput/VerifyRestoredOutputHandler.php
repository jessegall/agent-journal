<?php

declare(strict_types=1);

namespace App\Processes\Commands\VerifyRestoredOutput;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\MarkSegmentRunCapture\MarkSegmentRunCaptureCommand;
use App\Processes\Data\RestoredCaptureState;
use App\Processes\Data\SegmentCapture;
use App\Processes\ManifestCheck;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;

// ----------[ Scopes ]----------

#[Scoped(ProcessRun::class, [new PredicateScope('acrossActors'), new PredicateScope('acrossProjects')])]

// ----------[ Attributes ]----------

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

        #[Bind]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private ManifestCheck $manifests,

    ) {}

    /**
     * @return Generator<int, MarkSegmentRunCaptureCommand, mixed, RestoredCaptureState>
     */
    public function handle(VerifyRestoredOutputCommand $command): Generator
    {
        $run = $this->run->resolve();
        $captures = [];

        foreach ($run->segmentsAtMost(ProcessRun::SEGMENT_LIMIT) as $segment) {
            yield new MarkSegmentRunCaptureCommand($segment->id, $this->manifests->stateOf($segment));

            $captures[] = new SegmentCapture($segment->id, $segment->capture_state);
        }

        return new RestoredCaptureState($captures);
    }
}
