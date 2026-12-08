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
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Scoped;

#[InCommandTransaction]

/**
 * Asks the agent whose command went on past its wait under a number for its attention once that command ended, so an
 * idle agent takes a turn and is told the output ended; a run of no agent, or one that never moved on, asks nobody.
 */
final readonly class RequestTurnForEndedOutput implements Listener
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private ActorAttention $attention,

    ) {}

    public function handle(RunOutcomeRecorded $event): void
    {
        $run = $this->run->resolve();
        $actor = $run->owningActor();

        if ($this->hasExistingSessionOutput($run, $actor)) {
            $this->attention->request($actor, AttentionOrigin::output($event->runId, $event->attemptId));
        }
    }

    private function hasExistingSessionOutput(ProcessRun $run, ActorReference $actor): bool
    {
        return ActorAbility::WorksInSessions->isHeldBy($actor) && $run->hasMovedOnOutput();
    }
}
