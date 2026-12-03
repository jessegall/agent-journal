<?php

declare(strict_types=1);

namespace App\States;

use App\Actors\ActorReference;
use App\Agents\Data\AgentText;
use App\Agents\Inputs\StopRequested;
use App\Agents\Inputs\ToolFinished;
use App\Agents\Models\Agent;
use App\Inboxes\Events\InboxLeft;
use App\Inboxes\Models\Inbox;
use App\Messages\Events\MessageRead;
use App\Messages\Events\MessageReadWorkFound;
use App\Messages\Events\MessageSent;
use App\Messages\Models\Message;
use App\States\Attributes\StateType;
use App\States\Concerns\ToolBudgetDecisions;
use App\States\Contracts\Work\DurableState;
use App\States\Contracts\Work\FinishingState;
use App\States\Contracts\Work\InstructingState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueSubjectState;
use App\States\Contracts\Work\WaitingState;
use App\States\Data\ReplyBudget;
use App\States\Decisions\Decision;
use App\States\References\SubjectReference;
use App\States\StartPayloads\InboxReading;
use App\States\StartPayloads\ReplyMessageStart;
use App\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Generator;

/**
 * An agent attached to an inbox with messages there it has not read. It keeps the unread messages and its tool uses;
 * once the budget is spent it refuses every tool but the journal's and reads until the agent reads. Each read pushes
 * the answering state for that message; it finishes when nothing is unread.
 */
#[StateType('core.messages.read', schemaVersion: 1)]
final class ReadMessageState extends AgentState implements DurableState, FinishingState, InstructingState, SubjectState, UniqueSubjectState, WaitingState
{
    use ToolBudgetDecisions;

    /**
     * The messages of this inbox the agent has not read, oldest first.
     *
     * @var list<string>
     */
    private array $unreadIds = [];

    private const int UNREAD_PAGE_LIMIT = 20;

    private int $toolUses = 0;

    /**
     * Whether the state has read the inbox's unread messages on entering; before that it is never finished.
     */
    private bool $hasEntered = false;

    private bool $isRecovering = false;

    private readonly string $inboxId;

    private readonly string $agentId;

    public function __construct(
        InboxReading $start,
        private readonly ReplyBudget $budget,
    ) {
        $this->inboxId = $start->inboxId;
        $this->agentId = $start->agentId;
        $this->isRecovering = $start->isRecovering;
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
        return $this->hasEntered && ! $this->isRecovering && ! $this->hasUnreadMessages();
    }

    public function isWaitingOnAgent(): bool
    {
        return $this->hasUnreadMessages();
    }

    public function instruction(): AgentText
    {
        return $this->mustActNow() ? $this->actNowText() : $this->unreadText();
    }

    // ----------[ Lifecycle ]----------

    /**
     * The state starts with every message of the inbox the agent has not read yet, oldest first; each has arrived in
     * the agent's session now.
     */
    public function onEnter(): void
    {
        $this->readUnreadPage();
        $this->hasEntered = true;
    }

    // ----------[ Hooks ]----------

    public function onStopRequested(StopRequested $input): Decision
    {
        if ($this->isFinished() || $input->stop->isAfterRefusedStop) {
            return Decision::delegate();
        }

        return Decision::deny($this->actNowText());
    }

    public function onToolFinished(ToolFinished $input): Decision
    {
        $this->toolUses++;

        return Decision::delegate();
    }

    // ----------[ Events ]----------

    /**
     * A message someone else sent into this inbox waits to be read, and has arrived in the agent's session.
     */
    public function onMessageSent(MessageSent $event): void
    {
        if ($event->inboxId === $this->inboxId && ! $this->isOwnAgent($event->sender)) {
            $this->readUnreadPage();
        }
    }

    /**
     * Reads the next page and starts reply work when the reader holds the grant.
     *
     * @return Generator<int, ReplyMessageState>
     */
    public function onMessageRead(MessageRead $event): Generator
    {
        if ($event->inboxId !== $this->inboxId || ! $this->isOwnAgent($event->reader)) {
            return;
        }

        $this->readUnreadPage();
        $this->toolUses = 0;

        yield from $this->replyWorkFor($event->messageId);
    }

    /**
     * @return Generator<int, ReplyMessageState>
     */
    public function onMessageReadWorkFound(MessageReadWorkFound $event): Generator
    {
        if ($event->inboxId !== $this->inboxId || $event->target->agentId !== $this->agentId) {
            return;
        }

        $this->isRecovering = false;

        yield from $this->replyWorkFor($event->messageId);
    }

    /**
     * The reply work of the message, when the reader holds the grant to reply.
     *
     * @return Generator<int, ReplyMessageState>
     */
    private function replyWorkFor(string $messageId): Generator
    {
        $reply = $this->replyFor($messageId);

        if ($reply !== null) {
            yield $reply;
        }
    }

    /**
     * The agent left the inbox: nothing there is its to read any more.
     */
    public function onInboxLeft(InboxLeft $event): void
    {
        if ($event->inboxId === $this->inboxId && $this->isOwnAgent($event->actor)) {
            $this->unreadIds = [];
        }
    }

    // ----------[ Internals ]----------

    private function readUnreadPage(): void
    {
        $agent = Agent::findExisting($this->agentId);
        $unread = Message::findUnreadIn($this->inboxId, $agent, self::UNREAD_PAGE_LIMIT);
        $unread->each(fn (Message $message) => $message->markDelivered(CarbonImmutable::now()));
        $this->unreadIds = array_values($unread->modelKeys());
    }

    private function replyFor(string $messageId): ReplyMessageState|null
    {
        $agent = Agent::findExisting($this->agentId);
        $message = Message::findGrantedReply($agent, $this->inboxId, $messageId);

        if ($message === null) {
            return null;
        }

        $start = new ReplyMessageStart($message, $this->agentId);

        return new ReplyMessageState($start, $this->budget);
    }

    private function hasUnreadMessages(): bool
    {
        return $this->unreadIds !== [];
    }

    private function isOwnAgent(ActorReference $actor): bool
    {
        return $actor->isAgentOf($this->agentId);
    }

    private function mustActNow(): bool
    {
        return ! $this->isFinished() && $this->budget->leftAfter($this->toolUses) === 0;
    }

    private function unreadText(): AgentText
    {
        return AgentText::of('core.messages.unread', [
            'count' => count($this->unreadIds),
            'left' => $this->budget->leftAfter($this->toolUses),
        ]);
    }

    private function actNowText(): AgentText
    {
        return AgentText::of('core.messages.read_now', ['count' => count($this->unreadIds)]);
    }
}
