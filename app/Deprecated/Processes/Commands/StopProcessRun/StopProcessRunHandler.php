<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\StopProcessRun;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Commands\MarkProcessRunStale\MarkProcessRunStaleCommand;
use App\Deprecated\Processes\Commands\MarkProcessRunStopped\MarkProcessRunStoppedCommand;
use App\Deprecated\Processes\Commands\RecordRunOutcome\RecordRunOutcomeCommand;
use App\Deprecated\Processes\Enums\RunLogicalResult;
use App\Deprecated\Processes\Enums\RunResultSource;
use App\Deprecated\Processes\Exceptions\StopRefused;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Processes\Commands\StopProcessRun\StopProcessRunCommand;

/**
 * Asks a claimed run to stop: it is stale for its supervisor, which starts no further segment, stops its process group
 * and reports the stop; a run never claimed stops at once, with Stopped as the result the journal decided.
 *
 * @deprecated
 */
#[Atomic]
final readonly class StopProcessRunHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProcessRunResolver $run,

    ) {}

    /**
     * @return Generator<int, MarkProcessRunStaleCommand|MarkProcessRunStoppedCommand|RecordRunOutcomeCommand, mixed, ProcessRun>
     *
     * @throws StopRefused
     */
    public function handle(StopProcessRunCommand $command): Generator
    {
        $reason = $command->reason;

        $run = $this->run->acrossActors()->acrossProjects()->byId($command->runId)->resolve();

        if ($run->lifecycle->isFinal()) {
            throw StopRefused::ended($run->id);
        }

        if (! $run->isUnclaimed()) {
            $run->requestStop($reason);

            return $run;
        }

        $staleReason = "stopped: {$reason}";

        yield new MarkProcessRunStaleCommand($run->id, $staleReason);
        yield new MarkProcessRunStoppedCommand($run->id, $reason);
        yield new RecordRunOutcomeCommand($run->id, RunLogicalResult::Stopped, RunResultSource::Journal);

        return $run;
    }
}
