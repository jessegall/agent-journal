<?php

declare(strict_types=1);

namespace App\Processes\Commands\StartSegmentRun;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;

/**
 * Starts the segment, whoever started its run.
 */
final readonly class StartSegmentRunHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('processRunId'), Lock, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

    ) {}

    public function handle(StartSegmentRunCommand $command): void
    {
        $segment = $this->run->resolve()->getSegmentRun($command->segmentRunId);

        $segment->start($command->host, $command->pid);
    }
}
