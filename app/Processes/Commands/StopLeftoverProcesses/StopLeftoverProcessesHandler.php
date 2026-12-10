<?php

declare(strict_types=1);

namespace App\Processes\Commands\StopLeftoverProcesses;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\MarkProcessRunStale\MarkProcessRunStaleCommand;
use App\Processes\Exceptions\RetryRefused;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Generator;

#[Atomic]
final readonly class StopLeftoverProcessesHandler implements CommandHandler
{
    /**
     * Why the run went stale: only a lost run has leftover processes, and a user stopped them.
     */
    private const string REASON = 'stopped: the run was lost and a user stopped what survived';

    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

    ) {}

    /**
     * @return Generator<int, MarkProcessRunStaleCommand, mixed, ProcessRun>
     *
     * @throws RetryRefused
     */
    public function handle(StopLeftoverProcessesCommand $command): Generator
    {
        $run = $this->run->resolve();

        $run->assertLost();

        yield new MarkProcessRunStaleCommand($run->id, self::REASON);

        return $run;
    }
}
