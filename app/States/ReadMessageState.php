<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Data\AgentText;
use App\Agents\Models\Agent;
use App\Inboxes\Events\InboxLeft;
use App\Inboxes\Models\Inbox;
use App\Messages\Events\MessageRead;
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
use App\States\Data\AnswerBudget;
use App\States\References\SubjectReference;
use App\States\StartPayloads\InboxReading;
use App\Support\ActorReference;
use App\Support\Decisions\Decision;
use App\Support\Inputs\StopRequested;
use App\Support\Inputs\ToolFinished;
use App\Support\RecordIdentity;
use Carbon\CarbonImmutable;
use PhpOption\Option;
use PhpOption\Some;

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

    private int $toolUses = 0;

    /**
     * Whether the state has read the inbox's unread messages on entering; before that it is never finished.
     */
    private bool $hasEntered = false;

    private readonly string $inboxId;

    private readonly string $agentId;

    public function __construct(
        InboxReading $start,
        private readonly AnswerBudget $budget,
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

    /**
     * @return Option<AgentText>
     */
    public function instruction(): Option
    {
        return new Some($this->mustActNow() ? $this->actNowText() : $this->unreadText());
    }

    // ----------[ Lifecycle ]----------

    /**
     * The state starts with every message of the inbox the agent has not read yet, oldest first; each has arrived in
     * the agent's session now.
     */
    public function onEnter(): void
    {
        $agent = Agent::query()->findOrFail($this->agentId);

        $unread = Message::query()->inInbox($this->inboxId)->unreadBy($agent)->get();
        $unread->each(fn (Message $message) => $message->markDelivered(CarbonImmutable::now()));
        $ids = $unread->map(fn (Message $message): string => $message->id)->all();
        $this->unreadIds = array_values($ids);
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
            $this->unreadIds = array_values(array_unique([...$this->unreadIds, $event->messageId]));
            $message = Message::query()->findOrFail($event->messageId);
            $message->markDelivered(CarbonImmutable::now());
        }
    }

    /**
     * The agent read one of its unread messages: it is no longer unread here; whether the agent answers it is the
     * grant's to decide.
     */
    public function onMessageRead(MessageRead $event): void
    {
        if ($event->inboxId === $this->inboxId && $this->isOwnAgent($event->reader)) {
            $this->unreadIds = array_values(array_diff($this->unreadIds, [$event->messageId]));
            $this->toolUses = 0;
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

    private function hasUnreadMessages(): bool
    {
        return $this->unreadIds !== [];
    }

    private function isOwnAgent(ActorReference $actor): bool
    {
        return $actor->isAgent() && $actor->id === $this->agentId;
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
