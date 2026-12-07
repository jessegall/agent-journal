<?php

declare(strict_types=1);

namespace App\Processes\Commands\StopProcessRun;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunResultSource;
use App\Processes\Exceptions\StopRefused;
use App\Processes\Models\ProcessRun;
use App\Processes\ProcessAdministration;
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

        #[Bind('runId'), Lock]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private ProcessAdministration $administration,
        private RunOutcomeRecorder $outcomes,

    ) {}

    /**
     * @throws StopRefused
     */
    public function handle(StopProcessRunCommand $command): ProcessRun
    {
        $run = $this->run->resolve();
        $actor = $command->actor();

        if (! $this->administration->isGrantedToCaller() && ! $run->isByActor($actor)) {
            throw StopRefused::ofAnotherActor($run->id);
        }

        if ($run->lifecycle->isFinal()) {
            throw StopRefused::ended($run->id);
        }

        // An unclaimed run never started, so it stops now; a claimed one stops when its supervisor reports its end.
        if ($run->isUnclaimed()) {
            $run->markStale("stopped: {$command->reason}");
            $run->markStopped($command->reason);
            $this->outcomes->record($run, RunLogicalResult::Stopped, RunResultSource::Journal);

            return $run;
        }

        $run->requestStop($command->reason);

        return $run;
    }
}
