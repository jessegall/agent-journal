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
use Domain\Core\Agents\Tests\Support\ReadsOverview;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Commands\ReadSkill\ReadSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\States\ReadSkillsState;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;

#[StateTest(ReadSkillsState::class)]
final class ReadSkillsStateTest extends EngineTestCase
{
    use ReadsOverview;
    use SeedsAccounts;

    public function test_an_unread_required_skill_holds_writing_tools_after_three_uses_until_it_is_read(): void
    {
        $user = $this->actor();
        $agent = $this->agent();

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

        $allowed = [
            $this->tool($agent, ToolType::Write),
            $this->tool($agent, ToolType::Shell),
            $this->tool($agent, ToolType::Write),
        ];

        $held = $this->tool($agent, ToolType::Write);
        $reading = $this->tool($agent, ToolType::Read);

        $this->asActor($agent, fn () => $this->dispatch(new ReadSkillCommand($skill->id)));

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

        $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(
                    name: 'Messages',
                    description: 'Read before answering messages.',
                    body: '# Messages',
                ),
            ),
        );

        $decisions = [];

        foreach (range(1, 5) as $use) {
            $decisions[] = $this->tool($agent, ToolType::Write);
        }

        $this->assertNotContains(HookDecision::Deny, $decisions);
    }

    public function test_a_second_session_start_keeps_one_reading_of_the_new_list(): void
    {
        $this->actor();

        $agent = $this->agent();

        $first = $this->dispatch(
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
        $this->asActor($agent, fn () => $this->dispatch(new ReadSkillCommand($first->id)));
        $this->beginSession($agent);

        $readings = ActorFrame::query()->forActor($agent->actorId())->forTypes(['skills.read'])->get();

        $this->assertCount(1, $readings);
        $this->assertSame([$first->id], $readings->first()->data['unreadIds']);
    }

    public function test_a_session_start_after_the_pin_changed_replaces_the_list(): void
    {
        $this->actor();

        $agent = $this->agent();

        $first = $this->dispatch(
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

        $this->dispatch(new DeleteSkillCommand($first->id));

        $this->beginSession($agent);

        $this->assertTrue($this->usesUntilHeld($agent)->isEmpty());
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

        $response = $this->dispatch(new ListenHookCommand($agent->actorId(), $call));

        $this->readOverviewAs($agent);

        return $response;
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
            $isHeld = $this->tool($agent, ToolType::Write)->is(HookDecision::Deny);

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

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call))->decision;
    }
}
