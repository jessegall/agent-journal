<?php

declare(strict_types=1);

namespace App\Processes\Commands\CountRunUpdate;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use PhpOption\Option;

/**
 * Counts the segment's update on its run, when the run and the segment are there.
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

    ) {}

    public function handle(CountRunUpdateCommand $command): void
    {
        $segment = $this->run->resolve()->flatMap(static fn (ProcessRun $run) => $run->segmentOf($command->segmentId));

        $segment->forAll($this->countUpdate(...));
    }

    private function countUpdate(SegmentRun $segment): void
    {
        $segment->run->countUpdateOf($segment->id);
    }
}
