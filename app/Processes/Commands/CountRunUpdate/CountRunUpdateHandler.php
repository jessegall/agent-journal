<?php

declare(strict_types=1);

namespace App\Processes\Commands\CountRunUpdate;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Processes\RunUpdateThrottle;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use PhpOption\Option;

/**
 * Counts the segment's update on its run, when the run is there and its live update is due.
 */
final readonly class CountRunUpdateHandler implements CommandHandler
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

    public function handle(CountRunUpdateCommand $command): void
    {
        $run = $this->run->resolve();

        if ($this->isRefreshNotDue($run)) {
            return;
        }

        $run->get()->segmentOf($command->segmentId)->forAll($this->countUpdate(...));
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
