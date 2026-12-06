<?php

declare(strict_types=1);

namespace App\Processes\Listeners;

use App\Actors\AttentionOrigin;
use App\Actors\Contracts\ActorAttention;
use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Processes\Events\RunOutcomeRecorded;
use App\Resolvers\Processes\ProcessOutputResolver;
use App\Resolvers\Processes\ProcessRunResolver;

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
        $run = ProcessRunResolver::forAnyActor($event->runId)->one()->resolve();
        $actor = $run->owningActor();

        if ($actor->isAgent() && ProcessOutputResolver::hasMovedOnFor($run->id)->resolve()) {
            $this->attention->request($actor, AttentionOrigin::output($event->runId, $event->attemptId));
        }
    }
}
