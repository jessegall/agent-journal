<?php

declare(strict_types=1);

namespace Domain\Agents\Listeners;

use Domain\Agents\AgentsDomain;
use Domain\Agents\Jobs\AnswerMessage;
use Domain\Agents\Models\Agent;
use Domain\Inboxes\Events\MessageCreated;
use Domain\Inboxes\InboxesDomain;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Hears a new message and queues an answer from each agent in its inbox that did not write it.
 */
final readonly class AnswerNewMessage
{
    public function __construct(
        private InboxesDomain $inboxes,
        private AgentsDomain $agents,
        private Dispatcher $jobs,
    ) {}

    /**
     * Queues an answer from each agent that reads the inbox when someone writes a message.
     */
    public function handle(MessageCreated $event): void
    {
        // An agent answers people, never another agent, so two agents in one inbox do not answer each other forever.
        if ($this->agents->forActorIds([$event->writerId])->isNotEmpty()) {
            return;
        }

        $readers = array_diff($this->inboxes->memberIdsOf($event->inboxId), [$event->writerId]);

        foreach ($this->agents->forActorIds(array_values($readers)) as $agent) {
            $this->queueAnswer($agent, $event);
        }
    }

    /**
     * Queues the agent's answer to the message.
     */
    private function queueAnswer(Agent $agent, MessageCreated $event): void
    {
        $this->jobs->dispatch(new AnswerMessage($agent->id, $event->inboxId, $event->messageId));
    }
}
