<?php

declare(strict_types=1);

namespace App\States;

use App\Actors\ActorReference;
use App\Agents\Dtos\AgentText;
use App\Agents\Inputs\ToolFinished;
use App\Agents\Models\Agent;
use App\Inboxes\Events\InboxLeft;
use App\Inboxes\Models\Inbox;
use App\Messages\Commands\RecordInboxDelivery\RecordInboxDeliveryCommand;
use App\Messages\Events\MessageRead;
use App\Messages\Events\MessageSent;
use App\Messages\Models\Message;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\States\Attributes\StateType;
use App\States\Behaviors\PreventsToolUse;
use App\States\Behaviors\RefusesStop;
use App\States\Concerns\AddressesWorkInbox;
use App\States\Contracts\InboxWorkFrame;
use App\States\Contracts\Work\DurableState;
use App\States\Contracts\Work\FinishingState;
use App\States\Contracts\Work\InstructingState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueSubjectState;
use App\States\Contracts\Work\WaitingState;
use App\States\Data\ReplyBudget;
use App\States\Decisions\StateReplyDecision;
use App\States\References\SubjectReference;
use App\States\StartPayloads\InboxReading;
use App\States\StartPayloads\ReplyMessageStart;
use App\Support\Data\RecordIdentity;
use Generator;

/**
 * An agent attached to an inbox with messages there it has not read. It keeps the unread messages and its tool uses;
 * once the budget is spent it refuses every tool but the journal's and reads until the agent reads. Each read pushes
 * the answering state for that message; it finishes when nothing is unread.
 */
#[StateType('core.messages.read', schemaVersion: 1)]
final class ReadMessageState extends AgentState implements DurableState, FinishingState, InboxWorkFrame, InstructingState, SubjectState, UniqueSubjectState, WaitingState
{
    use AddressesWorkInbox;

    private const int UNREAD_PAGE_LIMIT = 20;

    /**
     * The messages of this inbox the agent has not read, oldest first.
     *
     * @var list<string>
     */
    private array $unreadIds = [];

    private int $toolUses = 0;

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

    public function onToolFinished(ToolFinished $input): StateReplyDecision
    {
        $this->toolUses++;

        return StateReplyDecision::delegate();
    }

    // ----------[ Events ]----------

    /**
     * A message someone else sent into this inbox waits to be read, and has arrived in the agent's session.
     *
     * @return Generator<int, RecordInboxDeliveryCommand>
     */
    public function onMessageSent(MessageSent $event): Generator
    {
        if ($this->isIncomingMessage($event->inboxId, $event->sender)) {
            yield $this->readUnreadPage();
        }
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
        }
    }

    // ----------[ Internals ]----------

    private function readUnreadPage(): RecordInboxDeliveryCommand
    {
        $agent = AgentResolver::one($this->agentId)->resolve();
        $inbox = InboxResolver::one($this->inboxId)->resolve();
        $unread = $inbox->unreadMessagesOf($agent, self::UNREAD_PAGE_LIMIT);
        $this->unreadIds = [...$unread->map(fn (Message $message) => $message->id)];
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
            'count' => $this->unreadCount(),
            'left' => $this->toolsRemaining(),
        ]);
    }

    private function actNowText(): AgentText
    {
        return AgentText::of('core.messages.read_now', ['count' => $this->unreadCount()]);
    }

    private function unreadCount(): int
    {
        $agent = AgentResolver::one($this->agentId)->resolve();

        $inbox = InboxResolver::one($this->inboxId)->resolve();

        return $inbox->unreadMessageCountOf($agent);
    }
}
