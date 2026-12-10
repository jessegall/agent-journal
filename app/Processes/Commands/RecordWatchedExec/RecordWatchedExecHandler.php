<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordWatchedExec;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Lock;

/**
 * Records the container and exec on the run, whoever started it.
 *
 * @deprecated
 */
final readonly class RecordWatchedExecHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProcessRunResolver $run,

    ) {}

    public function handle(RecordWatchedExecCommand $command): void
    {
        $run = $this->run->acrossActors()->acrossProjects()->byId($command->processRunId)->resolve();

        $run->recordExec($command->containerId, $command->execId);
    }
}
