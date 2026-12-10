<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\CountRunUpdate;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use PhpOption\Option;
use App\Deprecated\Processes\Commands\CountRunUpdate\CountRunUpdateCommand;

/**
 * Counts the segment's update on its run, when the run and the segment are there.
 *
 * @deprecated
 */
final readonly class CountRunUpdateHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<Option<ProcessRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private ProcessRunResolver $run,

    ) {}

    public function handle(CountRunUpdateCommand $command): void
    {
        $segment = $this->run->acrossActors()->acrossProjects()->byId($command->runId)->resolve()->flatMap(static fn (ProcessRun $run) => $run->segmentOf($command->segmentId));

        $segment->forAll($this->countUpdate(...));
    }

    private function countUpdate(SegmentRun $segment): void
    {
        $segment->run->countUpdateOf($segment->id);
    }
}
