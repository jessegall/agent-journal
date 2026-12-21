<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\States\Concerns\EndsWhenReplied;
use Domain\Core\Agents\States\Contracts\ReplyOwingState;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Generator;
use Override;

/**
 * Keeps a journal subagent's assignment open on its stack: the brief and its parent's newest message, which it reminds
 * the subagent of at each start of a turn in the assignment's inbox, until a reply covers that message or the parent
 * withdraws the work.
 */
#[State(Actor::class, 'agents.subagent', uniqueBy: new Some(['inboxId']))]
final class SubagentState extends ActorState implements ReplyOwingState
{
    use EndsWhenReplied;

    /**
     * The inbox of the assignment.
     */
    public string $inboxId;

    /**
     * The actor of the parent that gave the work.
     */
    public string $parentActorId;

    /**
     * The parent's brief, the first message of the inbox.
     */
    public string $briefId;

    /**
     * The parent's newest message, which a reply has to cover.
     */
    public string $owedMessageId;

    /**
     * The newest message's number in the inbox.
     */
    public int $owedMessageNumber = 0;

    /**
     * Whether the assignment is answered or cancelled.
     */
    public bool $isDone = false;

    public function __construct(private readonly DriverRunStore $runs) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self && $incoming->owedMessageNumber > $this->owedMessageNumber) {
            $this->owedMessageId = $incoming->owedMessageId;
            $this->owedMessageNumber = $incoming->owedMessageNumber;
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isDone;
    }

    // ----------[ Hooks ]----------

    /**
     * Reminds the subagent of its work when a turn in the assignment's inbox starts.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): Generator
    {
        $isInInbox = $this->runs->openRunOfActor($this->actorId)->filter($this->isInInbox(...))->isDefined();

        if ($isInInbox) {
            yield new ContextLine(__('agents.prompts.subagent_brief', [
                'inbox' => $this->inboxId,
                'message' => $this->owedMessageId,
            ]));
        }
    }

    // ----------[ Events ]----------

    /**
     * Ends the assignment when the parent agent was deleted, so no reminder or answer is owed to it any more.
     *
     * @param  AgentDeleted  $event
     * @return list<never>
     */
    public function onAgentDeleted(AgentDeleted $event): array
    {
        if ($event->actorId === $this->parentActorId) {
            $this->isDone = true;
        }

        return [];
    }

    /**
     * Ends the assignment when the parent deleted its brief, and goes back to the brief when it deleted a later message.
     *
     * @param  MessageDeleted  $event
     * @return list<never>
     */
    public function onMessageDeleted(MessageDeleted $event): array
    {
        if ($event->messageId === $this->briefId) {
            $this->isDone = true;
        } elseif ($event->messageId === $this->owedMessageId) {
            $this->owedMessageId = $this->briefId;
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Whether the run is a turn in the assignment's inbox.
     */
    private function isInInbox(DriverRun $run): bool
    {
        return $run->subject === InboxSubject::of($this->inboxId);
    }

    /**
     * The message the agent owes an answer.
     */
    private function owedMessageId(): string
    {
        return $this->owedMessageId;
    }

    /**
     * Whether an answer on purpose to that message is the answer the agent owes: only one to the newest message is.
     */
    private function isAnsweredWith(string $messageId): bool
    {
        return $this->isOwedMessage($messageId);
    }
}
