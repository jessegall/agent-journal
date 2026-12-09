<?php

declare(strict_types=1);

namespace App\Processes\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Processes\Events\ProcessRunUpdateCounted;
use App\Processes\Events\RunChanged;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Scoped;
use Generator;

/**
 * Notifies the live pages of a run of what changed in a segment, once the update that numbered it is saved.
 */
final readonly class PublishRunChange implements Listener
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

    ) {}

    /**
     * @return Generator<int, RunChanged, mixed, void>
     */
    public function handle(ProcessRunUpdateCounted $fact): Generator
    {
        $segment = $this->run->resolve()->getSegmentRun($fact->segmentRunId);

        yield new RunChanged($fact->runId, $fact->sequence, [$segment->projection()]);
    }
}
