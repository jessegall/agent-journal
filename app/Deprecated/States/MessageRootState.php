<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\AttentionOrigin;
use App\Deprecated\Actors\Commands\RequestActorAttention\RequestActorAttentionCommand;
use App\Agents\Models\Agent;
use App\Messages\Contracts\MessageWorkGranted;
use App\Messages\Data\ReplyRecoveryCursor;
use App\Messages\Events\MessageSent;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use App\Deprecated\Sessions\Enums\SessionTurnStatus;
use App\Deprecated\Sessions\Events\SessionOpened;
use App\Deprecated\Sessions\Events\SessionTurnRecorded;
use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\Decisions\RecoveryOffer;
use App\Deprecated\States\Decisions\RecoveryOfferList;
use App\Deprecated\States\StartPayloads\InboxReading;
use App\Deprecated\States\StartPayloads\ReplyMessageStart;
use App\Deprecated\States\StartPayloads\SessionStart;
use Generator;
use App\Deprecated\States\SessionRootState;
use App\Deprecated\States\StateBuilder;

/**
 * @deprecated
 */
#[StateType('core.messages.root', schemaVersion: 1)]
final class MessageRootState extends SessionRootState
{
    private const int UNREAD_PAGE_LIMIT = 20;

    private const int REPLY_PAGE_LIMIT = 20;

    private string|null $lastInboxId = null;

    private ReplyRecoveryCursor|null $lastReply = null;

    public function __construct(SessionStart $start, private readonly StateBuilder $states)
    {
        parent::__construct($start);
    }

    public function onMessageSent(MessageSent $event): RecoveryOfferList
    {
        if ($event->sender->isAgentOf($this->target->agentId)) {
            return RecoveryOfferList::none();
        }

        return new RecoveryOfferList($this->recoverSent($event->inboxId, $event->messageId));
    }

    /**
     * @return Generator<int, RecoveryOffer, bool, void>
     */
    private function recoverSent(string $inboxId, string $messageId): Generator
    {
        $agent = AgentResolver::one($this->target->agentId)->resolve();

        if (! $agent->hasUnreadMessage($messageId)) {
            return;
        }

        $reader = $this->states->make(new InboxReading($inboxId, $agent->id));
        $recipient = ActorReference::of($agent);
        $origin = AttentionOrigin::message($messageId);
        $attention = new RequestActorAttentionCommand($recipient, $origin);

        yield new RecoveryOffer($reader, $attention);
    }

    public function onMessageWorkGranted(MessageWorkGranted $event): RecoveryOfferList
    {
        if (! $event->reader->isAgentOf($this->target->agentId)) {
            return RecoveryOfferList::none();
        }

        return new RecoveryOfferList($this->recoverGranted($event->inboxId, $event->messageId));
    }

    /**
     * @return Generator<int, AgentState, bool, void>
     */
    private function recoverGranted(string $inboxId, string $messageId): Generator
    {
        $agent = AgentResolver::one($this->target->agentId)->resolve();
        $inbox = InboxResolver::one($inboxId)->resolve();
        $found = $inbox->grantedUnansweredMessageOf($agent, $messageId);

        if ($found->isDefined()) {
            $read = $found->get();

            yield $this->states->make(new ReplyMessageStart($read, $agent->id));

            return;
        }

        if ($agent->hasUnreadMessage($messageId)) {
            yield $this->states->make(new InboxReading($inboxId, $agent->id));
        }
    }

    public function onSessionOpened(SessionOpened $event): RecoveryOfferList
    {
        if (! $event->stackTarget()->isSameAs($this->target)) {
            return RecoveryOfferList::none();
        }

        return new RecoveryOfferList($this->recoverWork());
    }

    public function onSessionTurnRecorded(SessionTurnRecorded $event): RecoveryOfferList
    {
        $isSelfExit = $event->sessionId === $this->target->sessionId && $event->status === SessionTurnStatus::Exited;

        if (! $isSelfExit) {
            return RecoveryOfferList::none();
        }

        return new RecoveryOfferList($this->recoverWork());
    }

    /**
     * @return Generator<int, AgentState, bool, void>
     */
    private function recoverWork(): Generator
    {
        $agent = AgentResolver::one($this->target->agentId)->resolve();

        yield from $this->recoverUnread($agent);
        yield from $this->recoverReplies($agent);
    }

    /**
     * @return Generator<int, AgentState, bool, void>
     */
    private function recoverUnread(Agent $agent): Generator
    {
        $inboxes = $agent->unreadInboxIds($this->lastInboxId, self::UNREAD_PAGE_LIMIT);

        foreach ($inboxes as $inboxId) {
            $start = new InboxReading($inboxId, $agent->id);

            $accepted = yield $this->states->make($start);

            if (! $accepted) {
                return;
            }

            $this->lastInboxId = $inboxId;
        }

        if ($this->isLastInboxPage($inboxes)) {
            $this->lastInboxId = null;
        }

    }

    /**
     * @return Generator<int, AgentState, bool, void>
     */
    private function recoverReplies(Agent $agent): Generator
    {
        $messages = $agent->grantedUnansweredMessages($this->lastReply, self::REPLY_PAGE_LIMIT);

        foreach ($messages as $message) {
            $start = new ReplyMessageStart($message, $agent->id);

            $accepted = yield $this->states->make($start);

            if (! $accepted) {
                return;
            }

            $this->lastReply = ReplyRecoveryCursor::from($message->asResource());
        }

        if ($this->isLastReplyPage($messages)) {
            $this->lastReply = null;
        }
    }

    /** @param  array<array-key, mixed>  $inboxes */
    private function isLastInboxPage(array $inboxes): bool
    {
        return count($inboxes) < self::UNREAD_PAGE_LIMIT;
    }

    /** @param  array<array-key, mixed>  $messages */
    private function isLastReplyPage(array $messages): bool
    {
        return count($messages) < self::REPLY_PAGE_LIMIT;
    }
}
