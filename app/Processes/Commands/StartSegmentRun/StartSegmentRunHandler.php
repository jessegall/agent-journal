<?php

declare(strict_types=1);

namespace App\Processes\Commands\StartSegmentRun;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Lock;

/**
 * Starts the segment, whoever started its run.
 *
 * @deprecated
 */
final readonly class StartSegmentRunHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProcessRunResolver $run,

    ) {}

    public function handle(StartSegmentRunCommand $command): void
    {
        $segment = $this->run->acrossActors()->acrossProjects()->byId($command->processRunId)->resolve()->getSegmentRun($command->segmentRunId);

        $segment->start($command->host, $command->pid);
    }
}
