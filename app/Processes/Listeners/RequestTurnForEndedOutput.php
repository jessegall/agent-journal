<?php

declare(strict_types=1);

namespace App\Processes\Listeners;

use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Actors\Commands\RequestActorAttention\RequestActorAttentionCommand;
use App\Actors\Enums\ActorAbility;
use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\TransactionResultListener;
use App\Processes\Events\RunOutcomeRecorded;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Scoped;
use Generator;

#[InCommandTransaction]

/**
 * Asks the agent whose command went on past its wait under a number for its attention once that command ended, so an
 * idle agent takes a turn and is told the output ended; a run of no agent, or one that never moved on, asks nobody.
 */
final readonly class RequestTurnForEndedOutput implements TransactionResultListener
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

    ) {}

    /**
     * @return Generator<int, RequestActorAttentionCommand, mixed, void>
     */
    public function handle(RunOutcomeRecorded $event): Generator
    {
        $run = $this->run->resolve();
        $actor = $run->owningActor();

        if ($this->hasExistingSessionOutput($run, $actor)) {
            $origin = AttentionOrigin::output($event->runId, $event->attemptId);

            yield new RequestActorAttentionCommand($actor, $origin);
        }
    }

    private function hasExistingSessionOutput(ProcessRun $run, ActorReference $actor): bool
    {
        return ActorAbility::WorksInSessions->isHeldBy($actor) && $run->hasMovedOnOutput();
    }
}
