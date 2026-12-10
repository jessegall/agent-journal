<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordWatchedExec;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;

/**
 * Records the container and exec on the run, whoever started it.
 */
final readonly class RecordWatchedExecHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('processRunId'), Lock, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

    ) {}

    public function handle(RecordWatchedExecCommand $command): void
    {
        $run = $this->run->resolve();

        $run->recordExec($command->containerId, $command->execId);
    }
}
