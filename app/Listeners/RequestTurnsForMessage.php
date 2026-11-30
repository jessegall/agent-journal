<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actors\AttentionOrigin;
use App\Actors\Contracts\ActorAttention;
use App\Agents\Drivers\Enums\PauseReason;
use App\Attributes\Listeners\InCommandTransaction;
use App\Contracts\Events\Listener;
use App\Events\Messages\MessageSent;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentRuntime;
use App\Models\Inboxes\InboxMember;
use App\Support\ActorReference;

/**
 * Asks every agent attached to the inbox but the sender for its attention, in the same transaction as the message, so
 * an idle agent turn requests to read it; an agent that runs no session is not asked for a turn.
 */
#[InCommandTransaction]
final readonly class RequestTurnsForMessage implements Listener
{
    public function __construct(private ActorAttention $attention) {}

    public function handle(MessageSent $event): void
    {
        foreach (InboxMember::resolveAttachedTo([$event->inboxId], Agent::class) as $agent) {
            if ($event->sender->isSameAs($agent)) {
                continue;
            }

            if ($event->sender->isUser()) {
                self::releaseInterrupt($agent);
            }

            $this->attention->request($agent, AttentionOrigin::message($event->messageId));
        }
    }

    /**
     * A person's message after Stop is their word to carry on: the hold Stop put on the agent's runtime is released, so
     * the turn the message asks for opens. A hold that needs attention stays until it is dealt with.
     */
    private static function releaseInterrupt(ActorReference $agent): void
    {
        $sessionId = Agent::query()->findOrFail($agent->id)->current_session_id;

        if ($sessionId === null) {
            return;
        }

        $runtime = AgentRuntime::query()->ofAgentSession($sessionId)->first();

        if ($runtime?->isHeldFor(PauseReason::Interrupted) === true) {
            $runtime->releaseHold();
        }
    }
}
