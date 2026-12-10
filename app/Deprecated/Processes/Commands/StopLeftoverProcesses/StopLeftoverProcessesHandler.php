<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\StopLeftoverProcesses;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Commands\MarkProcessRunStale\MarkProcessRunStaleCommand;
use App\Deprecated\Processes\Exceptions\RetryRefused;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Processes\Commands\StopLeftoverProcesses\StopLeftoverProcessesCommand;

/**
 * @deprecated
 */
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

        #[Lock]
        private ProcessRunResolver $run,

    ) {}

    /**
     * @return Generator<int, MarkProcessRunStaleCommand, mixed, ProcessRun>
     *
     * @throws RetryRefused
     */
    public function handle(StopLeftoverProcessesCommand $command): Generator
    {
        $run = $this->run->acrossActors()->acrossProjects()->byId($command->runId)->resolve();

        $run->assertLost();

        yield new MarkProcessRunStaleCommand($run->id, self::REASON);

        return $run;
    }
}
