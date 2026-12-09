<?php

declare(strict_types=1);

namespace App\Processes\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Processes\Events\SegmentRunCaptured;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Processes\RunUpdateThrottle;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use PhpOption\Option;

/**
 * A committed chunk changes its segment's activity view: the pages that show the run get a live update, at most one a
 * second.
 */
#[InCommandTransaction]
final readonly class RefreshRunActivity implements Listener
{
    /**
     * @param  ProcessRunResolver<Option<ProcessRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private RunUpdateThrottle $updateThrottle,

    ) {}

    public function handle(SegmentRunCaptured $captured): void
    {
        $run = $this->run->resolve();

        if ($this->isRefreshNotDue($run)) {
            return;
        }

        $run->get()->segmentOf($captured->segmentId)->forAll($this->countUpdate(...));
    }

    private function countUpdate(SegmentRun $segment): void
    {
        $segment->run->countUpdateOf($segment->id);
    }

    /**
     * @param  Option<ProcessRun>  $run
     */
    private function isRefreshNotDue(Option $run): bool
    {
        return $run->isEmpty() || ! $this->updateThrottle->isDue($run->get()->id);
    }
}
