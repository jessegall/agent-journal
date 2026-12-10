<?php

declare(strict_types=1);

namespace App\Processes\Commands\MarkProcessRunStopped;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;

/**
 * Marks the run stopped, whoever started it.
 */
final readonly class MarkProcessRunStoppedHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('processRunId'), Lock, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

    ) {}

    public function handle(MarkProcessRunStoppedCommand $command): void
    {
        $run = $this->run->resolve();

        $run->markStopped($command->reason);
    }
}
