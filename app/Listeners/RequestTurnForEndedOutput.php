<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actors\AttentionOrigin;
use App\Actors\Contracts\ActorAttention;
use App\Attributes\Listeners\InCommandTransaction;
use App\Contracts\Events\Listener;
use App\Events\Processes\RunOutcomeRecorded;
use App\Models\Runs\ProcessRun;

/**
 * Asks the agent whose command went on past its wait under a number for its attention once that command ended, so an
 * idle agent takes a turn and is told the output ended; a run of no agent, or one that never moved on, asks nobody.
 */
#[InCommandTransaction]
final readonly class RequestTurnForEndedOutput implements Listener
{
    public function __construct(private ActorAttention $attention) {}

    public function handle(RunOutcomeRecorded $event): void
    {
        $run = ProcessRun::findForAnyActor($event->runId);
        $actor = $run->owningActor();

        if ($actor->isAgent() && $run->hasOutputNumber()) {
            $this->attention->request($actor, AttentionOrigin::output($event->runId, $event->attemptId));
        }
    }
}
