<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Models\Agent;
use App\Messages\Contracts\MessageWorkGranted;
use App\Messages\Events\MessageReadWorkFound;
use App\Messages\Events\MessageSent;
use App\Messages\Models\Message;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Events\SessionOpened;
use App\Sessions\Events\SessionTurnRecorded;
use App\States\Attributes\StateType;
use App\States\StartPayloads\InboxReading;
use App\States\StartPayloads\SessionStart;
use Generator;

#[StateType('core.messages.root', schemaVersion: 1)]
final class MessageRootState extends SessionRootState
{
    private const int UNREAD_PAGE_LIMIT = 4;

    private const int REPLY_PAGE_LIMIT = 1;

    private string|null $lastInboxId = null;

    private string|null $lastMessageId = null;

    public function __construct(SessionStart $start, private readonly StateBuilder $states)
    {
        parent::__construct($start);
    }

    /** @return Generator<int, AgentState> */
    public function onMessageSent(MessageSent $event): Generator
    {
        if ($event->sender->isAgentOf($this->target->agentId)) {
            return;
        }

        $agent = Agent::findExisting($this->target->agentId);
        $unread = Message::query()->unreadBy($agent)->whereKey($event->messageId)->exists();

        if (! $unread) {
            return;
        }

        yield $this->states->make(new InboxReading($event->inboxId, $agent->id));
    }

    /** @return Generator<int, AgentState|MessageReadWorkFound> */
    public function onMessageWorkGranted(MessageWorkGranted $event): Generator
    {
        if (! $event->reader->isAgentOf($this->target->agentId)) {
            return;
        }

        $agent = Agent::findExisting($this->target->agentId);
        $read = Message::query()->grantedUnansweredBy($agent)->whereKey($event->messageId)->exists();

        if ($read) {
            yield from $this->recoverReply($event->inboxId, $event->messageId);

            return;
        }

        if (Message::query()->unreadBy($agent)->whereKey($event->messageId)->exists()) {
            yield $this->states->make(new InboxReading($event->inboxId, $agent->id));
        }
    }

    /** @return Generator<int, AgentState|MessageReadWorkFound> */
    public function onSessionOpened(SessionOpened $event): Generator
    {
        if ($event->stackTarget()->isSameAs($this->target)) {
            yield from $this->recoverWork();
        }
    }

    /** @return Generator<int, AgentState|MessageReadWorkFound> */
    public function onSessionTurnRecorded(SessionTurnRecorded $event): Generator
    {
        if ($event->sessionId === $this->target->sessionId && $event->status === SessionTurnStatus::Exited) {
            yield from $this->recoverWork();
        }
    }

    /** @return Generator<int, AgentState|MessageReadWorkFound> */
    private function recoverWork(): Generator
    {
        $agent = Agent::findExisting($this->target->agentId);
        $inboxes = Message::resolveUnreadInboxIds($agent, $this->lastInboxId, self::UNREAD_PAGE_LIMIT);

        foreach ($inboxes as $inboxId) {
            yield $this->states->make(new InboxReading($inboxId, $agent->id));
            $this->lastInboxId = $inboxId;
        }

        if (count($inboxes) < self::UNREAD_PAGE_LIMIT) {
            $this->lastInboxId = null;
        }

        $messages = Message::findGrantedReplyPage($agent, $this->lastMessageId, self::REPLY_PAGE_LIMIT);

        foreach ($messages as $message) {
            yield from $this->recoverReply($message->inbox_id, $message->id);
            $this->lastMessageId = $message->id;
        }

        if (count($messages) < self::REPLY_PAGE_LIMIT) {
            $this->lastMessageId = null;
        }
    }

    /** @return Generator<int, AgentState|MessageReadWorkFound> */
    private function recoverReply(string $inboxId, string $messageId): Generator
    {
        yield $this->states->make(new InboxReading($inboxId, $this->target->agentId, isRecovering: true));
        yield new MessageReadWorkFound($this->target, $inboxId, $messageId);
    }
}
