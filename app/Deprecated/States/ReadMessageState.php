<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Dtos\AgentText;
use App\Agents\Inputs\ToolFinished;
use App\Inboxes\Events\InboxLeft;
use App\Inboxes\Models\Inbox;
use App\Messages\Commands\RecordInboxDelivery\RecordInboxDeliveryCommand;
use App\Messages\Events\MessageRead;
use App\Messages\Events\MessageSent;
use App\Messages\Models\Message;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\Behaviors\PreventsToolUse;
use App\Deprecated\States\Behaviors\RefusesStop;
use App\Deprecated\States\Concerns\AddressesWorkInbox;
use App\Deprecated\States\Contracts\AcknowledgesContextLine;
use App\Deprecated\States\Contracts\InboxWorkFrame;
use App\Deprecated\States\Contracts\Work\DurableState;
use App\Deprecated\States\Contracts\Work\FinishingState;
use App\Deprecated\States\Contracts\Work\InstructingState;
use App\Deprecated\States\Contracts\Work\SubjectState;
use App\Deprecated\States\Contracts\Work\UniqueSubjectState;
use App\Deprecated\States\Contracts\Work\WaitingState;
use App\Deprecated\States\Data\ReplyBudget;
use App\Deprecated\States\Decisions\ContextLine;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\States\StartPayloads\InboxReading;
use App\Deprecated\States\StartPayloads\ReplyMessageStart;
use App\Deprecated\Support\Data\RecordIdentity;
use Generator;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\ReplyMessageState;

/**
 * An agent's unread messages of an inbox: each is offered once, numbered, at the next tool hook; once its tool budget
 * is spent it refuses every tool but the journal's until the agent reads. Each read pushes the answering state for that
 * message; it finishes when nothing is unread.
 *
 * @deprecated
 */
#[StateType('core.messages.read', schemaVersion: 1)]
final class ReadMessageState extends AgentState implements AcknowledgesContextLine, DurableState, FinishingState, InboxWorkFrame, InstructingState, SubjectState, UniqueSubjectState, WaitingState
{
    use AddressesWorkInbox;

    private const int UNREAD_PAGE_LIMIT = 20;

    private const string NOTICE_RECEIPT_PREFIX = 'core.messages.unread_notice:';

    /**
     * The messages of this inbox the agent has not read, oldest first.
     *
     * @var list<string>
     */
    private array $unreadIds = [];

    /**
     * The number of each unread message within the inbox, by message id.
     *
     * @var array<string, int>
     */
    private array $unreadNumbers = [];

    /**
     * The unread messages a hook reply already offered the agent, so none is offered twice.
     *
     * @var list<string>
     */
    private array $offeredIds = [];

    private int $toolUses = 0;

    /**
     * How many messages of this inbox the agent has not read, the ones past the unread page included.
     */
    private int $unreadCount = 0;

    /**
     * Whether the state has read the inbox's unread messages on entering; before that it is never finished.
     */
    private bool $hasEntered = false;

    private readonly string $inboxId;

    private readonly string $agentId;

    public function __construct(
        InboxReading $start,
        private readonly ReplyBudget $budget,
    ) {
        $this->inboxId = $start->inboxId;
        $this->agentId = $start->agentId;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->inboxId, 0);
    }

    public function stateSubject(): RecordIdentity
    {
        return new RecordIdentity(Inbox::linkType(), $this->inboxId);
    }

    public function isFinished(): bool
    {
        return $this->hasEntered && ! $this->hasUnreadMessages();
    }

    public function isWaitingOnAgent(): bool
    {
        return $this->hasUnreadMessages();
    }

    public function instruction(): AgentText
    {
        if ($this->mustActNow()) {
            return $this->actNowText();
        }

        return $this->unreadText();
    }

    /**
     * The reply held the notice of this message: it is offered, and stays unread until the agent reads it.
     */
    public function acknowledgeContextLine(string $receiptKey): void
    {
        if (! str_starts_with($receiptKey, self::NOTICE_RECEIPT_PREFIX)) {
            return;
        }

        $prefixLength = strlen(self::NOTICE_RECEIPT_PREFIX);
        $messageId = substr($receiptKey, $prefixLength);

        if (! in_array($messageId, $this->offeredIds, true)) {
            $this->offeredIds[] = $messageId;
        }
    }

    public function behaviours(): array
    {
        return [
            new PreventsToolUse($this->toolsRemaining(...), $this->actNowText(...), PreventsToolUse::isReadOnly(...)),
            new RefusesStop($this->actNowText(), RefusesStop::afterRefusal(...)),
        ];
    }

    // ----------[ Lifecycle ]----------

    /**
     * The state starts with every message of the inbox the agent has not read yet, oldest first; each has arrived in
     * the agent's session now.
     */
    public function onEnter(): RecordInboxDeliveryCommand
    {
        $this->hasEntered = true;

        return $this->readUnreadPage();
    }

    // ----------[ Hooks ]----------

    /**
     * Counts the tool use and offers each unread message not offered yet, so the agent can read it during the turn.
     *
     * @return Generator<int, ContextLine|StateReplyDecision>
     */
    public function onToolFinished(ToolFinished $input): Generator
    {
        $this->toolUses++;

        foreach ($this->unofferedIds() as $messageId) {
            yield $this->noticeOf($messageId);
        }

        yield StateReplyDecision::delegate();
    }

    // ----------[ Events ]----------

    /**
     * A message someone else sent into this inbox waits to be read; while the unread page has room it joins the page
     * and has arrived in the agent's session.
     *
     * @return Generator<int, RecordInboxDeliveryCommand>
     */
    public function onMessageSent(MessageSent $event): Generator
    {
        $isOnPage = in_array($event->messageId, $this->unreadIds, true);
        $isNewIncoming = $this->isIncomingMessage($event->inboxId, $event->sender) && ! $isOnPage;

        if (! $isNewIncoming) {
            return;
        }

        $this->unreadCount++;

        if ($this->isUnreadPageFull()) {
            return;
        }

        $this->unreadIds[] = $event->messageId;
        $this->unreadNumbers[$event->messageId] = $event->number;
        $reader = ActorReference::forAgent($this->agentId);

        yield new RecordInboxDeliveryCommand($this->inboxId, reader: $reader, messageIds: [$event->messageId]);
    }

    /**
     * Reads the next page and starts reply work when the reader holds the grant.
     *
     * @return Generator<int, RecordInboxDeliveryCommand|ReplyMessageState>
     */
    public function onMessageRead(MessageRead $event): Generator
    {
        if (! $this->isAgentInInbox($event->inboxId, $event->reader)) {
            return;
        }

        yield $this->readUnreadPage();

        $this->toolUses = 0;

        $reply = $this->replyFor($event->messageId);

        if ($reply !== null) {
            yield $reply;
        }
    }

    /**
     * The agent left the inbox: nothing there is its to read any more.
     */
    public function onInboxLeft(InboxLeft $event): void
    {
        if ($this->isAgentInInbox($event->inboxId, $event->actor)) {
            $this->unreadIds = [];
            $this->unreadCount = 0;
        }
    }

    // ----------[ Internals ]----------

    private function readUnreadPage(): RecordInboxDeliveryCommand
    {
        $agent = AgentResolver::one($this->agentId)->resolve();
        $inbox = InboxResolver::one($this->inboxId)->resolve();
        $unread = $inbox->unreadMessagesOf($agent, self::UNREAD_PAGE_LIMIT);
        $this->unreadIds = [...$unread->map(fn (Message $message) => $message->id)];
        $this->unreadNumbers = $unread->mapWithKeys(fn (Message $message) => [$message->id => $message->number])->all();
        $this->unreadCount = $inbox->unreadMessageCountOf($agent);
        $reader = ActorReference::of($agent);

        return new RecordInboxDeliveryCommand($this->inboxId, reader: $reader, messageIds: $this->unreadIds);
    }

    private function replyFor(string $messageId): ReplyMessageState|null
    {
        $agent = AgentResolver::one($this->agentId)->resolve();
        $inbox = InboxResolver::one($this->inboxId)->resolve();
        $found = $inbox->grantedUnansweredMessageOf($agent, $messageId);

        if ($found->isEmpty()) {
            return null;
        }

        $message = $found->get();

        $start = new ReplyMessageStart($message, $this->agentId);

        return new ReplyMessageState($start, $this->budget);
    }

    /**
     * @return list<string>
     */
    private function unofferedIds(): array
    {
        return array_values(array_diff($this->unreadIds, $this->offeredIds));
    }

    /**
     * The numbered line that names one unread message and how to read it, acknowledged once the reply holds it.
     */
    private function noticeOf(string $messageId): ContextLine
    {
        $text = AgentText::of('core.messages.unread_notice', [
            'number' => $this->unreadNumbers[$messageId],
            'inbox' => strtoupper($this->inboxId),
            'message' => $messageId,
        ]);

        return new ContextLine($text, self::NOTICE_RECEIPT_PREFIX.$messageId);
    }

    private function isUnreadPageFull(): bool
    {
        return count($this->unreadIds) >= self::UNREAD_PAGE_LIMIT;
    }

    private function hasUnreadMessages(): bool
    {
        return $this->unreadIds !== [];
    }

    private function isSameAgent(ActorReference $actor): bool
    {
        return $actor->isAgentOf($this->agentId);
    }

    private function isIncomingMessage(string $inboxId, ActorReference $sender): bool
    {
        return $inboxId === $this->inboxId && ! $this->isSameAgent($sender);
    }

    private function isAgentInInbox(string $inboxId, ActorReference $actor): bool
    {
        return $inboxId === $this->inboxId && $this->isSameAgent($actor);
    }

    private function toolsRemaining(): int
    {
        return $this->budget->leftAfter($this->toolUses);
    }

    private function mustActNow(): bool
    {
        return $this->toolsRemaining() === 0;
    }

    private function unreadText(): AgentText
    {
        return AgentText::of('core.messages.unread', [
            'count' => $this->unreadCount,
            'left' => $this->toolsRemaining(),
        ]);
    }

    private function actNowText(): AgentText
    {
        return AgentText::of('core.messages.read_now', ['count' => $this->unreadCount]);
    }
}
