<?php

declare(strict_types=1);

namespace App\Processes\Commands\StopProcessRun;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\MarkProcessRunStale\MarkProcessRunStaleCommand;
use App\Processes\Commands\MarkProcessRunStopped\MarkProcessRunStoppedCommand;
use App\Processes\Commands\RecordRunOutcome\RecordRunOutcomeCommand;
use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunResultSource;
use App\Processes\Exceptions\StopRefused;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Generator;

/**
 * Asks a claimed run to stop: it is stale for its supervisor, which starts no further segment, stops its process group
 * and reports the stop; a run never claimed stops at once, with Stopped as the result the journal decided.
 */
#[Atomic]
final readonly class StopProcessRunHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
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

        $run = $this->run->resolve();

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
