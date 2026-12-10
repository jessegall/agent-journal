<?php

declare(strict_types=1);

namespace Domain\Rules\Support\States;

use App\Agents\Dtos\AgentText;
use App\Agents\Inputs\ContextCompacted;
use App\Agents\Inputs\SessionStarted;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\Work\BaseState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueState;
use App\States\Decisions\ContextLine;
use App\States\References\SubjectReference;
use App\States\StartPayloads\SessionStart;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\ActiveRuleResolver;
use Generator;

/**
 * The project's rules, right above the root of every stack: at each session start and after each compaction it
 * notifies the agent every active rule, oldest first, so a rule switched off is gone at the next of them.
 *
 * @deprecated
 */
#[StateType('rules.rules', schemaVersion: 1)]
final class RulesState extends AgentState implements BaseState, SubjectState, UniqueState
{
    private readonly string $sessionId;

    public function __construct(SessionStart $start)
    {
        $this->sessionId = $start->target->sessionId;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->sessionId, 0);
    }

    // ----------[ Hooks ]----------

    /**
     * @return Generator<int, ContextLine>
     */
    public function onSessionStarted(SessionStarted $input): Generator
    {
        return $this->ruleLines();
    }

    /**
     * @return Generator<int, ContextLine>
     */
    public function onContextCompacted(ContextCompacted $input): Generator
    {
        return $this->ruleLines();
    }

    // ----------[ Internals ]----------

    /**
     * @return Generator<int, ContextLine>
     */
    private function ruleLines(): Generator
    {
        foreach (ActiveRuleResolver::now()->resolve() as $rule) {
            yield new ContextLine(AgentText::of('rules.reminder', ['number' => $rule->number, 'text' => $rule->text]));
        }
    }
}
