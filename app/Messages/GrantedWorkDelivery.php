<?php

declare(strict_types=1);

namespace App\Messages;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Inboxes\Models\InboxMember;
use App\Messages\Models\Message;
use App\Messages\Models\MessageHandling;
use App\Projects\Contracts\Work\StackTransaction;
use App\States\Contracts\Work\AgentStacks;
use App\States\StartPayloads\AnswerMessageStart;
use App\States\StartPayloads\InboxReading;
use App\States\StateBuilder;
use App\Support\ActorReference;
use App\Support\Time\Contracts\ServerClock;

/**
 * Delivers a granted message's work to its reader once: the answering state goes onto the reader's running stack and
 * the grant is marked delivered in the same commit. A reader with no running session keeps its grant pending for its
 * next session; a reader that left the inbox gets nothing, and the grant is not moved.
 */
final readonly class GrantedWorkDelivery
{
    /**
     * The most unread inboxes and unanswered messages one pass takes up, so a pass never fills the reader's stack;
     * the next pass, at the reader's next turn end or session start, takes up the rest.
     */
    private const int MESSAGE_LIMIT = 20;

    public function __construct(
        private StackTransaction $transaction,
        private AgentStacks $stacks,
        private StateBuilder $states,
        private ServerClock $clock,
    ) {}

    public function deliver(string $messageId, ActorReference $reader): void
    {
        if (! $reader->isAgent() || AgentSession::findLiveOf($reader->id) === null) {
            return;
        }

        $this->transaction->run(fn () => $this->deliverLocked($messageId, $reader));
    }

    /**
     * Finds the agent's messages again in a pass of its own: each inbox with unread messages since the agent joined
     * gets its reading state, and each message it was granted and never answered gets its answering state once.
     */
    public function reconcile(Agent $agent): void
    {
        if (AgentSession::findLiveOf($agent->id) === null) {
            return;
        }

        $this->transaction->run(fn () => $this->reconcileLocked($agent));
    }

    /**
     * Inside an open stack transaction: the reconcile pass of the agent, a bounded page of each kind of work.
     */
    public function reconcileLocked(Agent $agent): void
    {
        $reader = ActorReference::of($agent);
        $unread = Message::query()->unreadBy($agent)->outsideJobs()->limit(self::MESSAGE_LIMIT);
        $inboxIds = $unread->pluck('inbox_id')->unique();

        foreach ($inboxIds as $inboxId) {
            $this->stacks->pushFor($reader, $this->states->make(new InboxReading((string) $inboxId, $reader->id)));
        }

        foreach (Message::query()->unansweredBy($agent)->outsideJobs()->limit(self::MESSAGE_LIMIT)->get() as $message) {
            $this->deliverLocked($message->id, $reader);
        }
    }

    /**
     * Inside an open stack transaction: delivers the reader's grant of the message, if it holds one not delivered yet.
     */
    public function deliverLocked(string $messageId, ActorReference $reader): void
    {
        $grant = MessageHandling::findLockedOfReader($messageId, $reader);

        if ($grant === null || $grant->delivered_at !== null) {
            return;
        }

        $message = Message::query()->findOrFail($messageId);

        if (! InboxMember::isAttached($message->inbox_id, $reader)) {
            return;
        }

        $this->stacks->pushFor($reader, $this->states->make(new AnswerMessageStart($message, $reader->id)));
        $grant->markDelivered($this->clock->now());
    }
}
