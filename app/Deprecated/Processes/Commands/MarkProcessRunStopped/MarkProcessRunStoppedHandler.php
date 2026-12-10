<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\MarkProcessRunStopped;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Processes\Commands\MarkProcessRunStopped\MarkProcessRunStoppedCommand;

/**
 * Marks the run stopped, whoever started it.
 *
 * @deprecated
 */
final readonly class MarkProcessRunStoppedHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProcessRunResolver $run,

    ) {}

    public function handle(MarkProcessRunStoppedCommand $command): void
    {
        $run = $this->run->acrossActors()->acrossProjects()->byId($command->processRunId)->resolve();

        $run->markStopped($command->reason);
    }
}
