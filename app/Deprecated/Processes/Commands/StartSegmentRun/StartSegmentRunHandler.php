<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\StartSegmentRun;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Processes\Commands\StartSegmentRun\StartSegmentRunCommand;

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
