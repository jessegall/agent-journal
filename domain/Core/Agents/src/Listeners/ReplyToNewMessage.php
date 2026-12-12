<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Queues an answer from each agent in the inbox of a new message, except the one that wrote it.
 */
final readonly class ReplyToNewMessage
{
    public function __construct(
        private InboxesApi $inboxes,
        private Dispatcher $jobs,
    ) {}

    /**
     * Queues an answer from each agent in the inbox when a user writes a message.
     */
    public function handle(MessageCreated $event): void
    {
        // An agent answers users, never another agent, so two agents in one inbox do not answer each other forever.
        if (Agent::query()->ofActorIds([$event->writerId])->exists()) {
            return;
        }

        $readers = array_diff($this->inboxes->memberIdsOf($event->inboxId), [$event->writerId]);

        foreach (Agent::query()->ofActorIds(array_values($readers))->get() as $agent) {
            $this->queueReply($agent, $event);
        }
    }

    /**
     * Queues the agent's answer to the message.
     */
    private function queueReply(Agent $agent, MessageCreated $event): void
    {
        $this->jobs->dispatch(new ReplyToMessage($agent->actor_id, $event->inboxId, $event->messageId));
    }
}
