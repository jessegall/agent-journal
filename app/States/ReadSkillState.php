<?php

declare(strict_types=1);

namespace App\States;

use App\Contracts\Events\Event;
use App\Events\Skills\SkillRead;
use App\Events\Skills\SkillReadAsked;
use App\Skills\Contracts\SkillSessionEvent;
use App\States\Attributes\StateType;
use App\States\Concerns\ToolBudgetDecisions;
use App\States\Contracts\Work\UniqueState;
use App\States\References\SubjectReference;
use App\States\StartPayloads\SessionStart;
use App\Support\Decisions\Decision;
use App\Support\Inputs\StopRequested;
use App\Support\Inputs\ToolFinished;
use App\Values\AgentText;
use PhpOption\Option;
use PhpOption\Some;

/**
 * An agent asked to read skills whole. It keeps the skills still to read and its tool uses; once the budget is spent it
 * refuses changes until every skill is read, and it finishes when its list is empty.
 */
#[StateType('core.skills.read', schemaVersion: 1)]
final class ReadSkillState extends AgentState implements UniqueState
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
     * Each ask still waiting for its read, in the order asked: the ask and skill, and the moment it was asked.
     *
     * @var list<array{ask: string, skill: string, askedAt: int}>
     */
    private array $pendingAsks = [];

    /**
     * The asks already fulfilled, so a late copy of one never asks again.
     *
     * @var list<string>
     */
    private array $fulfilledAsks = [];

    private int $toolUses = 0;

    /**
     * Whether an ask reached the state; before that it is never finished, so it stays live to hear it.
     */
    private bool $hasBeenAsked = false;

    private readonly string $sessionId;

    public function __construct(SessionStart $start)
    {
        $this->sessionId = $start->target->sessionId;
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

    public function onStop(StopRequested $input): Decision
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

            $isKnown = in_array($ask, array_column($this->pendingAsks, 'ask'), true)
                || in_array($ask, $this->fulfilledAsks, true);

            if (! $isKnown) {
                $this->pendingAsks[] = [
                    'ask' => $ask,
                    'skill' => $skillKey,
                    'askedAt' => $event->askedAtMicroseconds,
                ];
            }
        }

        $before = $this->skillKeys;
        $this->skillKeys = $this->pendingSkills();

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
        $waiting = [];

        foreach ($this->pendingAsks as $pending) {
            if ($pending['skill'] !== $event->skillKey || $pending['askedAt'] > $event->readAtMicroseconds) {
                $waiting[] = $pending;

                continue;
            }

            $this->fulfilledAsks = array_slice([...$this->fulfilledAsks, $pending['ask']], -self::REMEMBERED_ASK_LIMIT);
        }

        $this->pendingAsks = $waiting;
        $this->skillKeys = $this->pendingSkills();
    }

    // ----------[ Internals ]----------

    /**
     * The skills of the asks still waiting, each once, in the order they were asked.
     *
     * @return list<string>
     */
    private function pendingSkills(): array
    {
        return array_values(array_unique(array_column($this->pendingAsks, 'skill')));
    }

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
