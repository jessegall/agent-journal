<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Data\AgentText;
use App\Agents\Inputs\SkillLoaded;
use App\Agents\Inputs\StopRequested;
use App\Agents\Inputs\ToolFinished;
use App\Skills\Commands\RecordSkillRead\RecordSkillReadCommand;
use App\Skills\Contracts\SkillSessionEvent;
use App\Skills\Events\SkillRead;
use App\Skills\Events\SkillReadAsked;
use App\States\Attributes\StateType;
use App\States\Concerns\ToolBudgetDecisions;
use App\States\Contracts\Events\Event;
use App\States\Contracts\Work\FinishingState;
use App\States\Contracts\Work\InstructingState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueState;
use App\States\Contracts\Work\WaitingState;
use App\States\Data\PendingSkillRead;
use App\States\Data\PendingSkillReads;
use App\States\Decisions\Decision;
use App\States\References\SubjectReference;
use App\States\StartPayloads\SessionStart;
use Generator;
use PhpOption\Option;
use PhpOption\Some;

/**
 * An agent asked to read skills whole. It keeps the skills still to read and its tool uses; once the budget is spent it
 * refuses changes until every skill is read, and it finishes when its list is empty.
 */
#[StateType('core.skills.read', schemaVersion: 1)]
final class ReadSkillState extends AgentState implements FinishingState, InstructingState, SubjectState, UniqueState, WaitingState
{
    use ToolBudgetDecisions;

    private const int MOST_TOOL_USES = 5;

    /**
     * How many fulfilled asks the state remembers to turn away their late copies.
     */
    private const int REMEMBERED_ASK_LIMIT = 50;

    /**
     * The skills the agent still has to read, in the order they were asked, each once.
     *
     * @var list<string>
     */
    private array $skillKeys = [];

    /**
     * Each request still waiting for its read, in the order it was made.
     */
    private PendingSkillReads $pendingRequests;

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
    private bool $hasBeenAsked = false;

    private readonly string $sessionId;

    public function __construct(SessionStart $start)
    {
        $this->sessionId = $start->target->sessionId;
        $this->pendingRequests = new PendingSkillReads();
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->sessionId, 0);
    }

    public function isFinished(): bool
    {
        return $this->hasBeenAsked && $this->skillKeys === [];
    }

    public function isWaitingOnAgent(): bool
    {
        return $this->skillKeys !== [];
    }

    /**
     * @return Option<AgentText>
     */
    public function instruction(): Option
    {
        return new Some($this->mustActNow() ? $this->actNowText() : $this->readText());
    }

    public function listensTo(Event $event): bool
    {
        return ! $event instanceof SkillSessionEvent || $event->sessionId === $this->sessionId;
    }

    // ----------[ Hooks ]----------

    public function onStopRequested(StopRequested $input): Decision
    {
        if (! $this->isWaitingOnAgent() || $input->stop->isAfterRefusedStop) {
            return Decision::delegate();
        }

        return Decision::deny($this->actNowText());
    }

    public function onToolFinished(ToolFinished $input): Decision
    {
        $this->toolUses++;

        return Decision::delegate();
    }

    /**
     * The agent loaded a skill whole: one it was asked to read is recorded as read, in the agent's own name, and the
     * read it raises takes it off the list.
     *
     * @return Generator<int, RecordSkillReadCommand|Decision>
     */
    public function onSkillLoaded(SkillLoaded $input): Generator
    {
        if (in_array($input->skillKey, $this->skillKeys, true)) {
            yield new RecordSkillReadCommand($this->sessionId, $input->skillKey, $input->evidence);
        }

        yield Decision::delegate();
    }

    // ----------[ Events ]----------

    /**
     * Skills the agent must read: each ask waits for a read of its own made after it, a copy of an ask already seen
     * or fulfilled changes nothing, and skills new to the list start a fresh budget of tool uses.
     */
    public function onSkillReadAsked(SkillReadAsked $event): void
    {
        $this->hasBeenAsked = true;

        foreach ($event->skillKeys as $skillKey) {
            $ask = "{$event->askId}:{$skillKey}";

            $isKnown = $this->pendingRequests->holds($ask)
                || in_array($ask, $this->fulfilledRequests, true);

            if (! $isKnown) {
                $this->pendingRequests = $this->pendingRequests->adding(
                    new PendingSkillRead($ask, $skillKey, $event->askedAtMicroseconds),
                );
            }
        }

        $before = $this->skillKeys;
        $this->skillKeys = $this->pendingRequests->skills();

        if (array_diff($this->skillKeys, $before) !== []) {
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

        $this->fulfilledRequests = array_slice($fulfilled, -self::REMEMBERED_ASK_LIMIT);
        $this->pendingRequests = $this->pendingRequests->withoutRepliedBy($event->skillKey, $readAt);
        $this->skillKeys = $this->pendingRequests->skills();
    }

    // ----------[ Internals ]----------

    private function mustActNow(): bool
    {
        return $this->isWaitingOnAgent() && $this->toolUses >= self::MOST_TOOL_USES;
    }

    private function readText(): AgentText
    {
        return AgentText::of('core.skills.read', [
            'skills' => implode(', ', $this->skillKeys),
            'left' => max(0, self::MOST_TOOL_USES - $this->toolUses),
        ]);
    }

    private function actNowText(): AgentText
    {
        return AgentText::of('core.skills.read_now', ['skills' => implode(', ', $this->skillKeys)]);
    }
}
