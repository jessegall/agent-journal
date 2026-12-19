<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Models\ActorFrame;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\SkillsApi;
use Domain\Skills\States\SkillsRootState;

#[StateTest(SkillsRootState::class)]
final class SkillsRootStateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_starting_session_names_each_required_skill_and_forgets_what_was_read(): void
    {
        $user = $this->actor();
        $agent = $this->agent();
        $skills = $this->domain(SkillsApi::class);

        $skill = $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(
                    name: 'Messages',
                    description: 'Read before answering messages.',
                    body: '# Messages',
                    isRequired: true,
                ),
            ),
        );

        $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(name: 'Tasks', description: 'Read before declaring a task.', body: '# Tasks'),
            ),
        );

        $this->asActor($agent, fn () => $skills->read($skill->id));

        $response = $this->beginSession($agent);

        $named = __('skills.states.root.on_session_started.text', [
            'number' => $skill->number,
            'skill' => 'Messages',
            'id' => $skill->id,
        ]);

        $this->assertStringContainsString($named, $response->context->getOrElse(''));
        $this->assertStringContainsString($skill->id, $response->context->getOrElse(''));
        $this->assertStringNotContainsString('Tasks', $response->context->getOrElse(''));
    }

    public function test_a_required_skill_read_in_one_session_holds_again_in_the_next_and_can_be_read_again(): void
    {
        $this->actor();

        $agent = $this->agent();
        $skills = $this->domain(SkillsApi::class);

        $skill = $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(
                    name: 'Messages',
                    description: 'Read before answering messages.',
                    body: '# Messages',
                    isRequired: true,
                ),
            ),
        );

        $this->beginSession($agent);

        $this->asActor($agent, fn () => $skills->read($skill->id));

        $readInFirst = $this->usesUntilHeld($agent);

        $this->beginSession($agent);

        $heldInSecond = $this->usesUntilHeld($agent);

        $this->asActor($agent, fn () => $skills->read($skill->id));

        $readInSecond = $this->usesUntilHeld($agent);

        $this->assertTrue($readInFirst->isEmpty());
        $this->assertSame(4, $heldInSecond->get());
        $this->assertTrue($readInSecond->isEmpty());
    }

    public function test_a_stack_saved_before_the_split_holds_the_tools_for_an_unread_skill_as_before(): void
    {
        $agent = $this->agent();

        ActorFrame::query()->forActor($agent->getKey())->forTypes(['skills.root'])->update(['data' => json_encode([
            'requiredSkillIds' => ['01JSKILLAAAAAAAAAAAAAAAAAA'],
            'readSkillIds' => [],
            'toolUses' => 3,
        ])]);

        $migration = require base_path('domain/Skills/database/migrations/2026_12_24_120000_split_skills_frames.php');

        $migration->up();

        $this->assertSame(HookDecision::Deny, $this->tool($agent, ToolType::Write));
    }

    /**
     * Starts a new session of the agent and gives the journal's answer.
     */
    private function beginSession(Actor $agent): HookResponse
    {
        $call = new HookCall(
            'SessionStart',
            ['source' => 'startup'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($agent->getKey(), $call));
    }

    /**
     * The use of a writing tool at which the agent is held, counting from one; none when five uses pass.
     *
     * @param  Actor  $agent
     * @return Option<int>
     */
    private function usesUntilHeld(Actor $agent): Option
    {
        foreach (range(1, 5) as $use) {
            $isHeld = $this->tool($agent, ToolType::Write) === HookDecision::Deny;

            if ($isHeld) {
                return new Some($use);
            }
        }

        return None::create();
    }

    /**
     * An agent actor, made beside the signed-in user.
     */
    private function agent(): Actor
    {
        return $this->agentActor();
    }

    /**
     * The decision on the agent's request to use a tool of the type.
     */
    private function tool(Actor $agent, ToolType $type): HookDecision
    {
        $call = new HookCall(
            'PreToolUse',
            [],
            $type,
            toolName: new Some('Tool'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($agent->getKey(), $call))->decision;
    }
}
