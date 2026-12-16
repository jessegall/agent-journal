<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\SkillsApi;
use Domain\Skills\States\SkillsRootState;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

#[StateTest(SkillsRootState::class)]
final class SkillsRootStateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_unread_required_skill_holds_writing_tools_after_three_uses_until_it_is_read(): void
    {
        $user = $this->actor();
        $agent = $this->agent();
        $skills = $this->domain(SkillsApi::class);

        $skill = $skills->create(CreateSkillData::from([
            'name' => 'Messages',
            'description' => 'Read before answering messages.',
            'body' => '# Messages',
            'isRequired' => true,
        ]));

        $this->beginSession($agent);

        $allowed = [
            $this->tool($agent, ToolType::Write),
            $this->tool($agent, ToolType::Shell),
            $this->tool($agent, ToolType::Write),
        ];

        $held = $this->tool($agent, ToolType::Write);
        $reading = $this->tool($agent, ToolType::Read);

        $this->asActor($agent, fn () => $skills->read($skill->id));

        $afterReading = $this->tool($agent, ToolType::Write);

        $this->assertNotContains(HookDecision::Deny, $allowed);
        $this->assertSame(HookDecision::Deny, $held);
        $this->assertNotSame(HookDecision::Deny, $reading);
        $this->assertNotSame(HookDecision::Deny, $afterReading);
    }

    public function test_a_skill_that_is_not_required_holds_nothing(): void
    {
        $user = $this->actor();
        $agent = $this->agent();

        $this->domain(SkillsApi::class)->create(CreateSkillData::from([
            'name' => 'Messages',
            'description' => 'Read before answering messages.',
            'body' => '# Messages',
        ]));

        $decisions = [];

        foreach (range(1, 5) as $use) {
            $decisions[] = $this->tool($agent, ToolType::Write);
        }

        $this->assertNotContains(HookDecision::Deny, $decisions);
    }

    public function test_a_starting_session_names_each_required_skill_and_forgets_what_was_read(): void
    {
        $user = $this->actor();
        $agent = $this->agent();
        $skills = $this->domain(SkillsApi::class);

        $skill = $skills->create(CreateSkillData::from([
            'name' => 'Messages',
            'description' => 'Read before answering messages.',
            'body' => '# Messages',
            'isRequired' => true,
        ]));

        $skills->create(CreateSkillData::from([
            'name' => 'Tasks',
            'description' => 'Read before declaring a task.',
            'body' => '# Tasks',
        ]));

        $this->asActor($agent, fn () => $skills->read($skill->id));

        $response = $this->beginSession($agent);

        $named = __('skills.states.root.on_session_started.text', [
            'number' => $skill->number,
            'skill' => 'Messages',
            'id' => $skill->id,
        ]);

        $this->assertStringContainsString($named, $response->context);
        $this->assertStringContainsString($skill->id, $response->context);
        $this->assertStringNotContainsString('Tasks', $response->context);
    }

    public function test_a_required_skill_read_in_one_session_holds_again_in_the_next_and_can_be_read_again(): void
    {
        $this->actor();

        $agent = $this->agent();
        $skills = $this->domain(SkillsApi::class);

        $skill = $skills->create(CreateSkillData::from([
            'name' => 'Messages',
            'description' => 'Read before answering messages.',
            'body' => '# Messages',
            'isRequired' => true,
        ]));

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

    /**
     * Starts a new session of the agent and gives the journal's answer.
     */
    private function beginSession(Actor $agent): HookResponse
    {
        $call = new HookCall('SessionStart', '', None::create(), ['source' => 'startup'], ToolType::Other, None::create());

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
        $call = new HookCall('PreToolUse', 'Tool', None::create(), [], $type, None::create());

        return $this->dispatch(new ListenHookCommand($agent->getKey(), $call))->decision;
    }
}
