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
use Domain\Skills\Commands\ReadSkills\ReadSkillsCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Events\SkillDeleted;
use Domain\Skills\States\ReadSkillsState;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordsStateEventDelivery;

#[TestSubject(ReadSkillsState::class)]
final class ReadSkillsStateTest extends EngineTestCase
{
    use ReadsOverview;
    use RecordsStateEventDelivery;
    use SeedsAccounts;

    public function test_an_unread_required_skill_holds_writing_tools_after_five_uses_until_it_is_read(): void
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
            $this->tool($agent, ToolType::Shell),
            $this->tool($agent, ToolType::Write),
        ];

        $held = $this->tool($agent, ToolType::Write);
        $reading = $this->tool($agent, ToolType::Read);

        $this->asActor($agent, fn () => $this->dispatch(new ReadSkillsCommand([$skill->id])));

        $afterReading = $this->tool($agent, ToolType::Write);

        $this->assertNotContains(HookDecision::Deny, $allowed);
        $this->assertSame(HookDecision::Deny, $held);
        $this->assertNotSame(HookDecision::Deny, $reading);
        $this->assertNotSame(HookDecision::Deny, $afterReading);
    }

    public function test_the_agent_is_told_what_to_read_and_then_of_its_last_tool_uses(): void
    {
        $this->actor();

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

        $this->openSession($agent);

        $announced = $this->finishedTool($agent);

        $this->readOverviewAs($agent);

        $lines = [];

        foreach (range(1, 5) as $use) {
            $this->tool($agent, ToolType::Write);

            $lines[$use] = $this->finishedTool($agent);
        }

        $this->asActor($agent, fn () => $this->dispatch(new ReadSkillsCommand([$skill->id])));

        $told = static fn (string $prompt, int $left): string => __("skills.prompts.{$prompt}", [
            'skills' => $skill->id,
            'left' => $left,
        ]);

        $within = strtr($told('read_within', 5), [
            '<<items>>' => $skill->id,
            '<<reasons>>' => '',
        ]);

        $this->assertStringContainsString($within, $announced);
        $this->assertStringNotContainsString($skill->id, $lines[2]);
        $this->assertStringContainsString($told('read_uses_left', 2), $lines[3]);
        $this->assertStringContainsString($told('read_uses_left', 0), $lines[5]);
        $this->assertStringNotContainsString($skill->id, $this->finishedTool($agent));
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

        foreach (range(1, 7) as $use) {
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
        $this->asActor($agent, fn () => $this->dispatch(new ReadSkillsCommand([$first->id])));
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

    public function test_deleting_a_skill_reaches_only_agents_still_waiting_to_read_it(): void
    {
        $this->actor();

        $waiting = $this->agent();
        $other = $this->agent();
        $firstData = CreateSkillData::new('Messages', 'Read before answering.', '# Messages', isRequired: true);
        $secondData = CreateSkillData::new('Tasks', 'Read before editing tasks.', '# Tasks', isRequired: true);
        $skill = $this->dispatch(new CreateSkillCommand($firstData));

        $this->dispatch(new CreateSkillCommand($secondData));

        $this->beginSession($waiting);
        $this->beginSession($other);

        $this->asActor($other, fn () => $this->dispatch(new ReadSkillsCommand([$skill->id])));

        $recipients = $this->recordStateEventDelivery(SkillDeleted::class);

        $this->dispatch(new DeleteSkillCommand($skill->id));

        $this->assertSame([$waiting->actorId()], $recipients->all());
    }

    /**
     * Starts a new session of the agent, which reads its overview, and gives the journal's answer.
     */
    private function beginSession(Actor $agent): HookResponse
    {
        $response = $this->openSession($agent);

        $this->readOverviewAs($agent);

        return $response;
    }

    /**
     * Starts a new session of the agent and gives the journal's answer.
     */
    private function openSession(Actor $agent): HookResponse
    {
        $call = new HookCall(
            'SessionStart',
            ['source' => 'startup'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
    }

    /**
     * The use of a writing tool at which the agent is held, counting from one; none when seven uses pass.
     *
     * @param  Actor  $agent
     * @return Option<int>
     */
    private function usesUntilHeld(Actor $agent): Option
    {
        foreach (range(1, 7) as $use) {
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

    /**
     * What the agent is told once it used a writing tool.
     */
    private function finishedTool(Actor $agent): string
    {
        $call = new HookCall(
            'PostToolUse',
            [],
            ToolType::Write,
            toolName: new Some('Tool'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $listen = fn (): HookResponse => $this->dispatch(new ListenHookCommand($agent->actorId(), $call));

        return $this->asActor($agent, $listen)->context->getOrElse('');
    }
}
