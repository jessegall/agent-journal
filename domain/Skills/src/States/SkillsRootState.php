<?php

declare(strict_types=1);

namespace Domain\Skills\States;

use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\StaleAfter;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StartWithHook;
use Domain\Core\Agents\AgentActorType;
use Domain\Skills\Events\SkillCreated;
use Domain\Skills\Events\SkillDeleted;
use Domain\Skills\Events\SkillRead;
use Domain\Skills\Publishing\PinnedSkillReader;
use Domain\Skills\Support\ToolSkillReader;
use Generator;
use Override;

/**
 * The state every agent starts with for its skills: it keeps which ones the agent has to read in this session and which
 * it read, and pushes the state that holds its tools until it read them all.
 */
#[StaleAfter(SkillCreated::class, SkillDeleted::class)]
#[State(AgentActorType::class, 'skills.root', isRoot: true)]
final class SkillsRootState extends ActorState implements ToolRuleSource
{
    /**
     * The setting of how many tools an agent may use before it must read its required skills.
     */
    public const string TOOL_USES_BEFORE_READING = 'skills.tool_uses_before_loading';

    /**
     * The skills the agent has to read in this session: those every session requires, and those of the tools it used.
     *
     * @var list<string>
     */
    public array $requiredIds = [];

    /**
     * The skills the agent read in this session.
     *
     * @var list<string>
     */
    public array $readIds = [];

    public function __construct(
        private readonly PinnedSkillReader $pinnedSkills,
        private readonly StateBuilder $states,
        private readonly ToolSkillReader $toolSkills,
    ) {}

    /**
     * Refuses each tool of the journal whose skill the agent did not read in this session, with how to read it.
     *
     * @param  ToolCaller  $caller
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        $rules = [];

        foreach ($this->unreadToolSkills($caller) as $skillId => $tools) {
            $reason = __('skills.prompts.read_for_tool', ['skill' => $skillId]);

            array_push($rules, ...ToolRuleData::denyJournalTools($tools, $reason));
        }

        return $rules;
    }

    // ----------[ Hooks ]----------

    /**
     * Starts both lists over, and pushes the reading of the skills every session requires.
     *
     * @param  HookCall  $call
     * @return list<ActorState>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): array
    {
        $this->readIds = [];
        $this->requiredIds = $this->pinnedSkills->requiredSkillIdsOf($this->actorId);

        if ($this->requiredIds === []) {
            return [];
        }

        return [$this->readingOf($this->requiredIds)];
    }

    /**
     * Adds the skill the tool requires to those the agent has to read, and pushes its reading when it was not read yet.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StartWithHook>
     */
    #[Hook(HookType::ToolRequested, includesSubagents: false)]
    public function onToolRequested(HookCall $call): Generator
    {
        $added = array_diff([...$this->toolSkills->skillFor($call)], $this->requiredIds);
        $unread = array_values(array_diff($added, $this->readIds));

        $this->requiredIds = [...$this->requiredIds, ...$added];

        if ($unread !== []) {
            yield new StartWithHook($this->readingOf($unread));
        }
    }

    // ----------[ Events ]----------

    /**
     * Keeps that the agent read the skill.
     *
     * @param  SkillRead  $event
     * @return list<never>
     */
    #[ForActor('readerId')]
    public function onSkillRead(SkillRead $event): array
    {
        if ($event->readerId === $this->actorId) {
            $this->readIds = array_values(array_unique([...$this->readIds, $event->skillId]));
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * The tools that require a skill the agent did not read, by the id of that skill; empty for one without a driver of
     * its own, which may not have the tool that reads a skill.
     *
     * @param  ToolCaller  $caller
     * @return array<string, list<string>>
     */
    private function unreadToolSkills(ToolCaller $caller): array
    {
        if ($caller->isObserved) {
            return [];
        }

        return array_diff_key($this->toolSkills->toolsBySkill(), array_flip($this->readIds));
    }

    /**
     * The state in which the agent reads the skills.
     *
     * @param  list<string>  $skillIds
     * @return ActorState
     */
    private function readingOf(array $skillIds): ActorState
    {
        return $this->states->build(ReadSkillsState::class, ['unreadIds' => $skillIds], $this->actorId);
    }
}
