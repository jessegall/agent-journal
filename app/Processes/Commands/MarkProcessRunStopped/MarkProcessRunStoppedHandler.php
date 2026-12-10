<?php

declare(strict_types=1);

namespace App\Processes\Commands\MarkProcessRunStopped;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Lock;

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
