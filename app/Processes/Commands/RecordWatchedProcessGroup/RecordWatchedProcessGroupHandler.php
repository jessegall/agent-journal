<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordWatchedProcessGroup;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Lock;

/**
 * Records the group on the run, whoever started it.
 *
 * @deprecated
 */
final readonly class RecordWatchedProcessGroupHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProcessRunResolver $run,

    ) {}

    public function handle(RecordWatchedProcessGroupCommand $command): void
    {
        $run = $this->run->acrossActors()->acrossProjects()->byId($command->processRunId)->resolve();

        $run->recordProcessGroup($command->groupId);
    }
}
