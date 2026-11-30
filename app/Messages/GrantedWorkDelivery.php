<?php

declare(strict_types=1);

namespace App\Messages;

use App\Contracts\Work\StackTransaction;
use App\Models\Agents\AgentSession;
use App\Models\Inboxes\InboxMember;
use App\Models\Messages\Message;
use App\Models\Messages\MessageHandling;
use App\States\Contracts\Work\AgentStacks;
use App\States\StartPayloads\AnswerMessageStart;
use App\States\States;
use App\Support\ActorReference;
use App\Time\Contracts\ServerClock;

/**
 * Delivers a granted message's work to its reader once: the answering state goes onto the reader's running stack and
 * the grant is marked delivered in the same commit. A reader with no running session keeps its grant pending for its
 * next session; a reader that left the inbox gets nothing, and the grant is not moved.
 */
final readonly class GrantedWorkDelivery
{
    public function __construct(
        private StackTransaction $transaction,
        private AgentStacks $stacks,
        private States $states,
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
