<?php

declare(strict_types=1);

namespace App\Processes\Commands\StopProcessRun;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunResultSource;
use App\Processes\Exceptions\StopRefused;
use App\Processes\Models\ProcessRun;
use App\Processes\RunOutcomeRecorder;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;

// ----------[ Scopes ]----------

#[Scoped(ProcessRun::class, [new PredicateScope('acrossActors'), new PredicateScope('acrossProjects')])]

/**
 * Asks a claimed run to stop: it is stale for its supervisor, which starts no further segment, stops its process group
 * and reports the stop; a run never claimed stops at once, with Stopped as the result the journal decided.
 */
final readonly class StopProcessRunHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private RunOutcomeRecorder $outcomes,

    ) {}

    /**
     * @throws StopRefused
     */
    public function handle(StopProcessRunCommand $command): ProcessRun
    {
        $reason = $command->reason;

        $run = $this->run->resolve();

        if ($run->lifecycle->isFinal()) {
            throw StopRefused::ended($run->id);
        }

        $this->stopOrRequestStop($run, $reason);

        return $run;
    }

    /** Stops an unclaimed run immediately and asks the supervisor to stop a claimed run. */
    private function stopOrRequestStop(ProcessRun $run, string $reason): void
    {
        if ($run->isUnclaimed()) {
            $this->stopUnclaimed($run, $reason);

            return;
        }

        $run->requestStop($reason);
    }

    private function stopUnclaimed(ProcessRun $run, string $reason): void
    {
        $run->markStale("stopped: {$reason}");
        $run->markStopped($reason);
        $this->outcomes->record($run, RunLogicalResult::Stopped, RunResultSource::Journal);
    }
}
