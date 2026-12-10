<?php

declare(strict_types=1);

namespace App\Processes\Commands\MarkProcessRunStale;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;

/**
 * Marks the run stale, whoever started it and in whichever project: the commands that yield it chose the run.
 */
final readonly class MarkProcessRunStaleHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('processRunId'), Lock, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

    ) {}

    public function handle(MarkProcessRunStaleCommand $command): void
    {
        $processRun = $this->run->resolve();

        $processRun->markStale($command->reason);
    }
}
