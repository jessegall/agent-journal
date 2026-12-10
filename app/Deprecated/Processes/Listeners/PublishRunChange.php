<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Listeners;

use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Processes\Events\ProcessRunUpdateCounted;
use App\Deprecated\Processes\Events\RunChanged;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;

/**
 * Notifies the live pages of a run of what changed in a segment, once the update that numbered it is saved.
 *
 * @deprecated
 */
final readonly class PublishRunChange implements Listener
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private ProcessRunResolver $run,

    ) {}

    public function handle(ProcessRunUpdateCounted $fact): RunChanged
    {
        $segment = $this->run->acrossActors()->acrossProjects()->byId($fact->runId)->resolve()->getSegmentRun($fact->segmentRunId);

        return new RunChanged($fact->runId, $fact->sequence, [$segment->projection()]);
    }
}
