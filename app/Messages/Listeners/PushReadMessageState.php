<?php

declare(strict_types=1);

namespace App\Messages\Listeners;

use App\Agents\Models\Agent;
use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Inboxes\Models\InboxMember;
use App\Messages\Events\MessageSent;
use App\States\Contracts\Work\AgentStacks;
use App\States\StartPayloads\InboxReading;
use App\States\StateBuilder;

/**
 * Puts the reading state of the inbox on the stack of every agent attached to it but the sender, in the same
 * transaction as the message; a reading state already there receives the message itself. An agent that runs no session
 * gets nothing.
 */
#[InCommandTransaction]
final readonly class PushReadMessageState implements Listener
{
    public function __construct(private AgentStacks $stacks, private StateBuilder $states) {}

    public function handle(MessageSent $event): void
    {
        foreach (InboxMember::resolveAttachedTo([$event->inboxId], Agent::class) as $agent) {
            if (! $event->sender->isSameAs($agent)) {
                $state = $this->states->make(new InboxReading($event->inboxId, $agent->id));

                $this->stacks->pushFor(
                    $agent,
                    $state,
                );
            }
        }
    }
}
