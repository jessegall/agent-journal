<?php

declare(strict_types=1);

namespace App\Processes\Commands\VerifyRestoredOutput;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Data\RestoredCaptureState;
use App\Processes\Data\SegmentCapture;
use App\Processes\ManifestCheck;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;

// ----------[ Scopes ]----------

#[Scoped(ProcessRun::class, [new PredicateScope('acrossActors'), new PredicateScope('acrossProjects')])]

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

    public function handle(VerifyRestoredOutputCommand $command): RestoredCaptureState
    {
        $run = $this->run->resolve();
        $captures = [];

        foreach ($run->segments()->limit(ProcessRun::SEGMENT_LIMIT)->get() as $segment) {
            $segment->markCapture($this->manifests->stateOf($segment));
            $captures[] = new SegmentCapture($segment->id, $segment->capture_state);
        }

        return new RestoredCaptureState($captures);
    }
}
