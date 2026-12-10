<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\RecordWatchedExec;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Processes\Commands\RecordWatchedExec\RecordWatchedExecCommand;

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
