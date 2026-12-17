<?php

declare(strict_types=1);

namespace Domain\Skills\States;

use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateBuilder;
use Domain\Core\Agents\Scripting\AgentRecipient;
use Domain\Skills\Models\Skill;
use Domain\Skills\Publishing\PinnedSkillReader;
use Generator;

/**
 * The state every agent starts with for its skills: at each session start it names the skills its pins require and
 * pushes the state that holds its tools until it read them.
 */
#[State(AgentRecipient::class, 'skills.root', isRoot: true)]
final class SkillsRootState extends ActorState
{
    /**
     * The setting of how many tools an agent may use before it must read its required skills.
     */
    public const string TOOL_USES_BEFORE_READING = 'skills.tool_uses_before_loading';

    public function __construct(
        private readonly PinnedSkillReader $pinnedSkills,
        private readonly StateBuilder $states,
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Names each required skill and pushes the reading of them.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|ActorState>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): Generator
    {
        $requiredIds = $this->pinnedSkills->requiredSkillIdsOf($this->actorId);
        $skills = Skill::query()->whereKey($requiredIds)->oldestNumberFirst()->get();

        foreach ($skills as $skill) {
            yield new ContextLine(__('skills.states.root.on_session_started.text', [
                'number' => $skill->number,
                'skill' => $skill->name,
                'id' => $skill->id,
            ]));
        }

        if ($skills->isNotEmpty()) {
            $values = [
                'unreadIds' => $skills->modelKeys(),
            ];

            yield $this->states->build(ReadSkillsState::class, $values, $this->actorId);
        }
    }
}
