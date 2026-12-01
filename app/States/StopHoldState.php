<?php

declare(strict_types=1);

namespace App\States;

use App\Events\Messages\MessageSent;
use App\Models\Agents\Agent;
use App\Models\Inboxes\InboxMember;
use App\States\Attributes\StateType;
use App\States\Contracts\Work\UniqueState;
use App\States\Contracts\Work\WorkHold;
use App\States\References\SubjectReference;
use App\States\StartPayloads\StopHoldStart;
use App\Support\ActorReference;

/**
 * The hold a Stop puts on an agent's session: while it is live no turn opens and no retry runs. A user's message in a
 * conversation the agent is in is their word to carry on, so the hold ends itself on it; a Resume takes it off.
 */
#[StateType(self::TYPE, schemaVersion: 1)]
final class StopHoldState extends AgentState implements UniqueState, WorkHold
{
    public const string TYPE = 'core.agents.stop-hold';

    private bool $isReleased = false;

    private readonly string $agentId;

    private readonly string $sessionId;

    public function __construct(StopHoldStart $start)
    {
        $this->agentId = $start->target->agentId;
        $this->sessionId = $start->target->sessionId;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->sessionId, 0);
    }

    public function isFinished(): bool
    {
        return $this->isReleased;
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

    // ----------[ Internals ]----------

    private function isInInbox(string $inboxId): bool
    {
        return array_any(
            InboxMember::resolveAttachedTo([$inboxId], Agent::class),
            fn (ActorReference $member) => $member->id === $this->agentId,
        );
    }
}
