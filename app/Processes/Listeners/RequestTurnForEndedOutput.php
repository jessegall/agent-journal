<?php

declare(strict_types=1);

namespace App\Processes\Listeners;

use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Actors\Contracts\ActorAttention;
use App\Actors\Enums\ActorAbility;
use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Processes\Events\RunOutcomeRecorded;
use App\Processes\Models\ProcessOutput;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessOutputResolver;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(ProcessRun::class, [new PredicateScope('acrossActors'), new PredicateScope('acrossProjects')])]

#[Scoped(ProcessOutput::class, [new PredicateScope('ofRun', new Bind('runId')), new PredicateScope('movedOn')])]

// ----------[ Attributes ]----------

#[InCommandTransaction]

/**
 * Asks the agent whose command went on past its wait under a number for its attention once that command ended, so an
 * idle agent takes a turn and is told the output ended; a run of no agent, or one that never moved on, asks nobody.
 */
final readonly class RequestTurnForEndedOutput implements Listener
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     * @param  ProcessOutputResolver<Collection<int, ProcessOutput>>  $outputs
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private ProcessRunResolver $run,

        #[Resolve(Resolve::COLLECTION)]
        private ProcessOutputResolver $outputs,

        // ----------[ Dependencies ]----------

        private ActorAttention $attention,

    ) {}

    public function handle(RunOutcomeRecorded $event): void
    {
        $run = $this->run->resolve();
        $actor = $run->owningActor();

        if ($this->hasExistingSessionOutput($actor)) {
            $this->attention->request($actor, AttentionOrigin::output($event->runId, $event->attemptId));
        }
    }

    private function hasExistingSessionOutput(ActorReference $actor): bool
    {
        return ActorAbility::WorksInSessions->isHeldBy($actor) && $this->outputs->exists();
    }
}
