<?php

declare(strict_types=1);

namespace App\Processes\Commands\MarkProcessRunStale;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Lock;

/**
 * Marks the run stale, whoever started it and in whichever project: the commands that yield it chose the run.
 *
 * @deprecated
 */
final readonly class MarkProcessRunStaleHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProcessRunResolver $run,

    ) {}

    public function handle(MarkProcessRunStaleCommand $command): void
    {
        $processRun = $this->run->acrossActors()->acrossProjects()->byId($command->processRunId)->resolve();

        $processRun->markStale($command->reason);
    }
}
