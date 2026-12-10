<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Agents\Dtos\AgentText;
use App\Agents\Inputs\FileEditRequested;
use App\Agents\Inputs\ShellCommandRequested;
use App\Agents\Inputs\StopRequested;
use App\Agents\Inputs\ToolFinished;
use App\Agents\Inputs\ToolRequested;
use App\Deprecated\Skills\Contracts\SkillSessionEvent;
use App\Deprecated\Skills\Events\SkillRead;
use App\Deprecated\Skills\Events\SkillReadRequested;
use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\Behaviors\PreventsToolUse;
use App\Deprecated\States\Behaviors\RefusesStop;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Contracts\Work\FinishingState;
use App\Deprecated\States\Contracts\Work\InstructingState;
use App\Deprecated\States\Contracts\Work\SubjectState;
use App\Deprecated\States\Contracts\Work\UniqueState;
use App\Deprecated\States\Contracts\Work\WaitingState;
use App\Deprecated\States\Data\PendingSkillRead;
use App\Deprecated\States\Data\PendingSkillReadList;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\States\StartPayloads\SessionStart;
use App\Deprecated\States\AgentState;

/**
 * An agent asked to read skills whole. It keeps the skills still to read and its tool uses; once the budget is spent it
 * refuses changes until every skill is read, and it finishes when its list is empty.
 *
 * @deprecated
 */
#[StateType('core.skills.read', schemaVersion: 1)]
final class ReadSkillState extends AgentState implements FinishingState, InstructingState, SubjectState, UniqueState, WaitingState
{
    private const int MOST_TOOL_USES = 5;

    /**
     * How many fulfilled asks the state remembers to turn away their late copies.
     */
    private const int REMEMBERED_REQUEST_LIMIT = 50;

    /**
     * The skills the agent still has to read, in the order they were asked, each once.
     *
     * @var list<string>
     */
    private array $skillKeys = [];

    /**
     * Each request still waiting for its read, in the order it was made.
     */
    private PendingSkillReadList $pendingRequests;

    /**
     * The asks already fulfilled, so a late copy of one never asks again.
     *
     * @var list<string>
     */
    private array $fulfilledRequests = [];

    private int $toolUses = 0;

    /**
     * Whether an ask reached the state; before that it is never finished, so it stays live to hear it.
     */
    private bool $hasBeenRequested = false;

    private readonly string $sessionId;

    public function __construct(SessionStart $start)
    {
        $this->sessionId = $start->target->sessionId;
        $this->pendingRequests = new PendingSkillReadList();
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->sessionId, 0);
    }

    public function isFinished(): bool
    {
        return $this->hasBeenRequested && $this->skillKeys === [];
    }

    public function isWaitingOnAgent(): bool
    {
        return $this->skillKeys !== [];
    }

    public function instruction(): AgentText
    {
        if ($this->mustActNow()) {
            return $this->actNowText();
        }

        return $this->readText();
    }

    public function listensTo(Event $event): bool
    {
        return ! $event instanceof SkillSessionEvent || $event->sessionId === $this->sessionId;
    }

    public function behaviours(): array
    {
        return [
            new PreventsToolUse($this->toolsRemaining(...), $this->actNowText(...), $this->passesTool(...)),
            new RefusesStop($this->actNowText(), $this->releasesStop(...)),
        ];
    }

    // ----------[ Hooks ]----------

    public function onToolFinished(ToolFinished $input): StateReplyDecision
    {
        $this->toolUses++;

        return StateReplyDecision::delegate();
    }

    // ----------[ Events ]----------

    /**
     * Skills the agent must read: each ask waits for a read of its own made after it, a copy of an ask already seen
     * or fulfilled changes nothing, and skills new to the list start a fresh budget of tool uses.
     */
    public function onSkillReadRequested(SkillReadRequested $event): void
    {
        $this->hasBeenRequested = true;

        $this->recordPendingReads($event->skillKeys, $event->requestId, $event->requestedAtMicroseconds);

        $before = $this->skillKeys;
        $this->skillKeys = $this->pendingRequests->skills();

        if ($this->hasNewSkillKeys($before)) {
            $this->toolUses = 0;
        }
    }

    /**
     * The agent read a skill whole: every ask of that skill made before the read is fulfilled, and a later ask still
     * waits for a read of its own.
     */
    public function onSkillRead(SkillRead $event): void
    {
        $readAt = $event->readAtMicroseconds;

        $fulfilled = [
            ...$this->fulfilledRequests,
            ...$this->pendingRequests->repliedBy($event->skillKey, $readAt),
        ];

        $this->fulfilledRequests = array_slice($fulfilled, -self::REMEMBERED_REQUEST_LIMIT);
        $this->pendingRequests = $this->pendingRequests->withoutRepliedBy($event->skillKey, $readAt);
        $this->skillKeys = $this->pendingRequests->skills();
    }

    // ----------[ Internals ]----------

    private function passesTool(FileEditRequested|ShellCommandRequested|ToolRequested $input): bool
    {
        return ! $this->isWaitingOnAgent() || PreventsToolUse::isReadOnly($input);
    }

    private function releasesStop(StopRequested $input): bool
    {
        return ! $this->isWaitingOnAgent() || RefusesStop::afterRefusal($input);
    }

    private function toolsRemaining(): int
    {
        return max(0, self::MOST_TOOL_USES - $this->toolUses);
    }

    private function mustActNow(): bool
    {
        return $this->isWaitingOnAgent() && $this->toolsRemaining() === 0;
    }

    private function readText(): AgentText
    {
        return AgentText::of('core.skills.read', [
            'skills' => implode(', ', $this->skillKeys),
            'left' => $this->toolsRemaining(),
        ]);
    }

    private function actNowText(): AgentText
    {
        return AgentText::of('core.skills.read_now', ['skills' => implode(', ', $this->skillKeys)]);
    }

    /** @param list<string> $keys */
    private function recordPendingReads(array $keys, string $requestId, int $requestedAt): void
    {
        foreach ($keys as $skillKey) {
            $request = "{$requestId}:{$skillKey}";

            $isKnown = $this->pendingRequests->holds($request)
                || in_array($request, $this->fulfilledRequests, true);

            if (! $isKnown) {
                $this->pendingRequests = $this->pendingRequests->adding(
                    new PendingSkillRead($request, $skillKey, $requestedAt),
                );
            }
        }
    }

    /** @param  array<array-key, mixed>  $before */
    private function hasNewSkillKeys(array $before): bool
    {
        return array_diff($this->skillKeys, $before) !== [];
    }
}
