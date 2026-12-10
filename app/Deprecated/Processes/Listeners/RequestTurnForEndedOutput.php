<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Listeners;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\AttentionOrigin;
use App\Deprecated\Actors\Commands\RequestActorAttention\RequestActorAttentionCommand;
use App\Deprecated\Actors\Enums\ActorAbility;
use App\Deprecated\Bus\Attributes\Listeners\InCommandTransaction;
use App\Deprecated\Bus\Contracts\TransactionResultListener;
use App\Deprecated\Processes\Events\RunOutcomeRecorded;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use Generator;

/**
 * @deprecated
 */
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

        private ProcessRunResolver $run,

    ) {}

    /**
     * @return Generator<int, RequestActorAttentionCommand, mixed, void>
     */
    public function handle(RunOutcomeRecorded $event): Generator
    {
        $run = $this->run->acrossActors()->acrossProjects()->byId($event->runId)->resolve();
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
