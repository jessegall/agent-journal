<?php

declare(strict_types=1);

namespace App\States;

use App\Events\Messages\MessageSent;
use App\Events\Sessions\StopHoldReleased;
use App\Models\Agents\Agent;
use App\Models\Inboxes\InboxMember;
use App\States\Attributes\StateType;
use App\States\Contracts\Work\FinishingState;
use App\States\Contracts\Work\UniqueState;
use App\States\Contracts\Work\WorkHold;
use App\States\References\SubjectReference;
use App\States\StartPayloads\StopHoldStart;
use App\Support\ActorReference;

/**
 * The hold a Stop, or a stop that kept failing, puts on an agent's session: while it is live no turn opens and no
 * retry runs. A user's message in the agent's conversation, a Resume, or the owner's release of this exact hold ends it.
 */
#[StateType(self::TYPE, schemaVersion: 1)]
final class StopHoldState extends AgentState implements FinishingState, UniqueState, WorkHold
{
    public const string TYPE = 'core.agents.stop-hold';

    private bool $isReleased = false;

    private readonly string $agentId;

    private readonly string $sessionId;

    private readonly string $holdId;

    public function __construct(StopHoldStart $start)
    {
        $this->agentId = $start->target->agentId;
        $this->sessionId = $start->target->sessionId;
        $this->holdId = $start->holdId;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->sessionId, 0);
    }

    public function isFinished(): bool
    {
        return $this->isReleased;
    }

    /**
     * A hold may take the last place of a full stack.
     */
    public function placesLeftFree(): int
    {
        return 0;
    }

    public function isWaitingOnAgent(): bool
    {
        return false;
    }

    // ----------[ Events ]----------

    /**
     * A user wrote in a conversation the agent is in: the hold ends, so the turn the message asks for opens.
     */
    public function onMessageSent(MessageSent $event): void
    {
        if ($event->sender->isUser() && $this->isInInbox($event->inboxId)) {
            $this->isReleased = true;
        }
    }

    /**
     * The owner released this exact hold; a release of another hold leaves it as it is.
     */
    public function onStopHoldReleased(StopHoldReleased $event): void
    {
        if ($event->sessionId === $this->sessionId && $event->holdId === $this->holdId) {
            $this->isReleased = true;
        }
    }

    // ----------[ Internals ]----------

    private function isInInbox(string $inboxId): bool
    {
        return array_any(
            InboxMember::resolveAttachedTo([$inboxId], Agent::class),
            fn (ActorReference $member) => $member->id === $this->agentId,
        );
    }
}
