<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Listeners;

use App\Engine\Presence\Models\ActorPresence;
use App\Engine\Publishing\Models\AgentPublication;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\States\Models\ActorFrame;
use App\Events\ActorRetired;

/**
 * Deletes what the engine kept for the work of an actor that works no more: its sessions, which each hold on to an
 * image, its frames, its presence and the files it was given.
 */
final readonly class DeleteRecordsOfRetiredActor
{
    /**
     * Deletes them; its runs stay, as messages name them.
     */
    public function handle(ActorRetired $retired): void
    {
        AgentSession::query()->forActorId($retired->actorId)->delete();
        ActorFrame::query()->forActorId($retired->actorId)->delete();
        ActorPresence::query()->forActorId($retired->actorId)->delete();
        AgentPublication::query()->forActorId($retired->actorId)->delete();
    }
}
