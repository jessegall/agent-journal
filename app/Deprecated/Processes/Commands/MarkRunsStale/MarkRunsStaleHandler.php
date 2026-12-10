<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\MarkRunsStale;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Commands\MarkProcessRunStale\MarkProcessRunStaleCommand;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Database\Eloquent\Collection;
use App\Deprecated\Processes\Commands\MarkRunsStale\MarkRunsStaleCommand;

/**
 * @deprecated
 */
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

        #[Many, Lock]
        private ProcessRunResolver $runs,

    ) {}

    /**
     * @return Generator<int, MarkProcessRunStaleCommand, mixed, int>
     */
    public function handle(MarkRunsStaleCommand $command): Generator
    {
        $runs = $this->runs->unfinishedInProject($command->projectId)->resolve();

        foreach ($runs as $run) {
            yield new MarkProcessRunStaleCommand($run->id, $command->reason);
        }

        return $runs->count();
    }
}
