<?php

declare(strict_types=1);

namespace App\Processes\Commands\MarkRunsStale;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\MarkProcessRunStale\MarkProcessRunStaleCommand;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;
use Illuminate\Database\Eloquent\Collection;

// ----------[ Scopes ]----------

#[Scoped(ProcessRun::class, new PredicateScope('unfinishedInProject', new Bind('projectId')))]

// ----------[ Attributes ]----------

#[Atomic]

/**
 * Marks a batch of the project's unfinished runs stale with the reason, and answers how many it marked.
 */
final readonly class MarkRunsStaleHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<Collection<int, ProcessRun>>  $runs
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION), Lock]
        private ProcessRunResolver $runs,

    ) {}

    /**
     * @return Generator<int, MarkProcessRunStaleCommand, mixed, int>
     */
    public function handle(MarkRunsStaleCommand $command): Generator
    {
        $runs = $this->runs->resolve();

        foreach ($runs as $run) {
            yield new MarkProcessRunStaleCommand($run->id, $command->reason);
        }

        return $runs->count();
    }
}
