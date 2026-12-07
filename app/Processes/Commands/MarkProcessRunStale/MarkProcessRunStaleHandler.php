<?php

declare(strict_types=1);

namespace App\Processes\Commands\MarkProcessRunStale;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;

// ----------[ Scopes ]----------

#[Scoped(ProcessRun::class, [new PredicateScope('acrossActors'), new PredicateScope('acrossProjects')])]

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

        #[Bind('processRunId'), Lock]
        private ProcessRunResolver $run,

    ) {}

    public function handle(MarkProcessRunStaleCommand $command): void
    {
        $processRun = $this->run->resolve();

        $processRun->markStale($command->reason);
    }
}
