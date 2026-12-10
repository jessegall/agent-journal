<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\RecordWatchedProcessGroup;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Processes\Commands\RecordWatchedProcessGroup\RecordWatchedProcessGroupCommand;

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
