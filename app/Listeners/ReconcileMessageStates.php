<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Attributes\Listeners\InCommandTransaction;
use App\Contracts\Events\Listener;
use App\Events\Sessions\SessionOpened;
use App\Messages\GrantedWorkDelivery;
use App\Models\Agents\Agent;
use App\Models\Messages\Message;
use App\Stacks\Contracts\Work\AgentStacks;
use App\Stacks\StartPayloads\InboxReading;
use App\Stacks\States;
use App\Support\ActorReference;

/**
 * A session that opens finds its agent's messages again: each inbox with unread messages since the agent joined gets
 * its reading state, and each message it read, was granted and never answered gets its answering state once, the
 * grant marked delivered. A read without a grant starts no work.
 */
#[InCommandTransaction]
final readonly class ReconcileMessageStates implements Listener
{
    private const int MESSAGE_LIMIT = 100;

    public function __construct(
        private AgentStacks $stacks,
        private States $states,
        private GrantedWorkDelivery $delivery,
    ) {}

    public function handle(SessionOpened $event): void
    {
        $model = Agent::query()->findOrFail($event->agentId);
        $agent = ActorReference::of($model);

        $inboxIds = Message::query()->unreadBy($model)->limit(self::MESSAGE_LIMIT)->pluck('inbox_id')->unique();

        foreach ($inboxIds as $inboxId) {
            $reading = $this->states->make(new InboxReading((string) $inboxId, $agent->id));

            $this->stacks->pushFor($agent, $reading);
        }

        $unanswered = Message::query()->unansweredBy($model)->limit(self::MESSAGE_LIMIT)->get();

        foreach ($unanswered as $message) {
            $this->delivery->deliverLocked($message->id, $agent);
        }
    }
}
