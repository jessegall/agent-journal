<?php

declare(strict_types=1);

namespace App\Processes\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Processes\Events\ProcessRunUpdateCounted;
use App\Processes\Events\RunChanged;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;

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
