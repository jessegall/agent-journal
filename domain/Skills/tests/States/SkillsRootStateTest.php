<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsStore;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\SkillsStore;
use Domain\Skills\States\SkillsRootState;
use PhpOption\None;

#[Tests(SkillsRootState::class)]
final class SkillsRootStateTest extends EngineTestCase
{
    public function test_an_unread_required_skill_holds_writing_tools_after_three_uses_until_it_is_read(): void
    {
        $user = $this->actor();
        $agent = $this->agent();
        $skills = $this->domain(SkillsStore::class);

        $skill = $skills->create(CreateSkillData::from([
            'name' => 'Messages',
            'description' => 'Read before answering messages.',
            'body' => '# Messages',
            'isRequired' => true,
        ]));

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

        $this->domain(SkillsStore::class)->create(CreateSkillData::from([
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
        $skills = $this->domain(SkillsStore::class);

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
        $call = new HookCall('SessionStart', '', None::create(), ['source' => 'startup'], ToolType::Other, None::create());

        $response = $this->dispatch(new ListenHookCommand($agent->getKey(), $call));

        $named = "Skill {$skill->number} (Messages)";
        $this->assertStringContainsString($named, $response->context);
        $this->assertStringContainsString($skill->id, $response->context);
        $this->assertStringNotContainsString('Tasks', $response->context);
    }

    /**
     * An agent actor, made beside the signed-in user.
     */
    private function agent(): Actor
    {
        $created = $this->domain(ActorsStore::class)->create();

        return $this->domain(ActorsStore::class)->findOrFail($created->id);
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
