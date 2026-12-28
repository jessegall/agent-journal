<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Settings\Settings;
use App\Engine\Shell\Commands\LearnShellClassification\LearnShellClassificationCommand;
use App\Engine\Shell\Data\LearnShellClassificationData;
use App\Engine\Shell\Lines\Enums\Action;
use App\Engine\Shell\Models\Support\ShapeClassificationSchemaBuilder;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Commands\ListenHooks\ListenHooksCommand;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Data\ToolCardData;
use App\Engine\States\Models\ToolCard;
use App\Mcp\Tools\LearnShellClassificationTool;
use Domain\Core\Agents\States\ClassifyCommandsState;
use Domain\Core\Agents\States\ShellLineState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ClassifyCommandsState::class)]
final class ClassifyCommandsStateTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string UNKNOWN_COMMAND = '`zork --fast build/out`';

    private const string REUSED_DRIVER_ID = 'toolu_7';

    public function test_a_command_the_journal_cannot_classify_is_requested_once(): void
    {
        $actorId = $this->agentActor()->actorId();

        $this->app->make(ShapeClassificationSchemaBuilder::class)->rebuild();

        $this->shellRequestOf($actorId, 'toolu_4', 'zork --fast build/out');

        $first = $this->shellFinishOf($actorId, 'toolu_4', 'zork --fast build/out');

        $this->shellRequestOf($actorId, 'toolu_5', 'zork --fast other/out');

        $again = $this->shellFinishOf($actorId, 'toolu_5', 'zork --fast other/out');

        $this->assertStringContainsString(self::UNKNOWN_COMMAND, $first->context->getOrElse(''));
        $this->assertStringContainsString(LearnShellClassificationTool::NAME, $first->context->getOrElse(''));
        $this->assertTrue($again->context->isEmpty());
    }

    public function test_a_child_of_the_agent_is_asked_for_a_command_it_ran_as_its_parent_is(): void
    {
        $actorId = $this->agentActor()->actorId();
        $ofChild = ['agent_id' => 'child'];

        $this->app->make(ShapeClassificationSchemaBuilder::class)->rebuild();

        $this->shellRequestOf($actorId, 'toolu_4', 'zork --fast build/out', $ofChild);

        $told = $this->shellFinishOf($actorId, 'toolu_4', 'zork --fast build/out', $ofChild);

        $this->assertStringContainsString(LearnShellClassificationTool::NAME, $told->context->getOrElse(''));
    }

    public function test_tools_are_refused_once_the_allowed_uses_pass_without_a_classification(): void
    {
        $actorId = $this->agentActor()->actorId();

        $this->app->make(ShapeClassificationSchemaBuilder::class)->rebuild();

        $limit = $this->app->make(Settings::class)->numberOf(ShellLineState::TOOL_USES_BEFORE_CLASSIFYING);

        $replies = [];

        foreach (range(1, $limit + 1) as $use) {
            $replies[] = $this->shellRequestOf($actorId, "toolu_{$use}", 'zork --fast build/out');
        }

        $this->assertSame(HookDecision::Neutral, $replies[$limit - 1]->decision);
        $this->assertSame(HookDecision::Deny, $replies[$limit]->decision);
        $this->assertStringContainsString(self::UNKNOWN_COMMAND, $replies[$limit]->reason->get());
    }

    public function test_tools_pass_again_once_the_command_is_classified(): void
    {
        $actorId = $this->agentActor()->actorId();

        $this->app->make(ShapeClassificationSchemaBuilder::class)->rebuild();

        $limit = $this->app->make(Settings::class)->numberOf(ShellLineState::TOOL_USES_BEFORE_CLASSIFYING);

        foreach (range(1, $limit) as $use) {
            $this->shellRequestOf($actorId, "toolu_{$use}", 'zork --fast build/out');
        }

        $data = LearnShellClassificationData::new('zork --fast build/out', [Action::Read]);

        $this->asActor($actorId, fn () => $this->dispatch(new LearnShellClassificationCommand($data)));

        $this->assertSame(HookDecision::Neutral, $this->shellRequestOf($actorId, 'toolu_9', 'ls')->decision);
    }

    #[WritesRecords('A card of a run, without a driver that opens one.')]
    public function test_the_prepared_rules_do_not_stay_once_the_question_ended_without_a_word(): void
    {
        $agent = $this->agentActor();

        $this->app->make(ShapeClassificationSchemaBuilder::class)->rebuild();

        $this->shellRequestOf($agent->actorId(), 'toolu_1', 'zork --fast build/out');
        $this->shellFinishOf($agent->actorId(), 'toolu_1', 'zork --fast build/out');

        ToolCard::create($agent, new ToolCardData('run-1', []));

        $data = LearnShellClassificationData::new('zork --fast build/out', [Action::Read]);

        $this->asActor($agent->actorId(), fn () => $this->dispatch(new LearnShellClassificationCommand($data)));

        $finish = new HookCall('PostToolUse', [], ToolType::Journal, toolName: new Some('mcp__journal__tasks_index'));

        $this->dispatch(new ListenHooksCommand($agent->actorId(), [$finish]));

        // Without a run there is nothing to prepare rules for, so the old ones are gone and not replaced.
        $this->assertTrue(ToolCard::query()->forActor($agent)->doesntExist());
    }

    public function test_a_function_the_line_defines_itself_is_not_requested(): void
    {
        $actorId = $this->agentActor()->actorId();

        $this->app->make(ShapeClassificationSchemaBuilder::class)->rebuild();

        $command = 'zork(){ ls "$1"; }; zork src';

        $this->shellRequestOf($actorId, 'toolu_4', $command);

        $this->assertTrue($this->shellFinishOf($actorId, 'toolu_4', $command)->context->isEmpty());
    }

    public function test_an_answer_of_another_agent_to_another_value_ends_the_question(): void
    {
        $actorId = $this->agentActor()->actorId();
        $otherId = $this->agentActor()->actorId();

        $this->app->make(ShapeClassificationSchemaBuilder::class)->rebuild();

        $limit = $this->app->make(Settings::class)->numberOf(ShellLineState::TOOL_USES_BEFORE_CLASSIFYING);

        foreach (range(1, $limit) as $use) {
            $this->shellRequestOf($actorId, "toolu_{$use}", "zork -c1-80 - <<'E'\nnotes\nE");
        }

        $this->assertSame(HookDecision::Deny, $this->shellRequestOf($actorId, 'toolu_8', 'ls')->decision);

        $data = LearnShellClassificationData::new("zork -c1-300 - <<'E'", [Action::Read]);

        $this->asActor($otherId, fn () => $this->dispatch(new LearnShellClassificationCommand($data)));

        $this->assertSame(HookDecision::Neutral, $this->shellRequestOf($actorId, 'toolu_9', 'ls')->decision);
    }

    public function test_a_question_kept_under_an_old_shape_ends_with_its_answer(): void
    {
        $actorId = $this->agentActor()->actorId();

        $this->app->make(ShapeClassificationSchemaBuilder::class)->rebuild();

        $state = $this->app->make(StateBuilder::class)->build(
            ClassifyCommandsState::class,
            ['unclassified' => ['zork -c1-80' => 'zork -c1-80']],
            $actorId,
        );

        $this->assertInstanceOf(ClassifyCommandsState::class, $state);
        $this->assertTrue($state->isCounting());

        $data = LearnShellClassificationData::new('zork -c1-80', [Action::Read]);

        $this->asActor($actorId, fn () => $this->dispatch(new LearnShellClassificationCommand($data)));

        $this->assertFalse($state->isCounting());
        $this->assertTrue($state->isFinished());
    }

    public function test_the_tools_of_the_journal_pass_while_other_tools_are_refused(): void
    {
        $actorId = $this->agentActor()->actorId();

        $this->app->make(ShapeClassificationSchemaBuilder::class)->rebuild();

        $limit = $this->app->make(Settings::class)->numberOf(ShellLineState::TOOL_USES_BEFORE_CLASSIFYING);

        foreach (range(1, $limit) as $use) {
            $this->shellRequestOf($actorId, "toolu_{$use}", 'zork --fast build/out');
        }

        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Journal,
            toolName: new Some('mcp__journal__messages_create'),
            toolSummary: None::create(),
        );

        $this->assertSame(HookDecision::Deny, $this->shellRequestOf($actorId, 'toolu_8', 'ls')->decision);
        $this->assertSame(HookDecision::Neutral, $this->dispatch(new ListenHookCommand($actorId, $call))->decision);
    }

    /**
     * The answer to the actor's driver telling that a shell line finished.
     */
    /**
     * @param  array<string, mixed>  $payload
     */
    private function shellFinishOf(
        string $actorId,
        string $toolCallId,
        string $command,
        array $payload = [],
    ): HookResponse {
        $shell = ShellCall::requested($toolCallId, $command);

        $call = new HookCall(
            'PostToolUse',
            $payload,
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some($shell),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($actorId, $call));
    }

    /**
     * The answer to the actor's driver asking to run a shell line.
     */
    /**
     * @param  array<string, mixed>  $payload
     */
    private function shellRequestOf(
        string $actorId,
        string $toolCallId,
        string $command,
        array $payload = [],
    ): HookResponse {
        $shell = ShellCall::requested($toolCallId, $command);

        $call = new HookCall(
            'PreToolUse',
            $payload,
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some($shell),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($actorId, $call));
    }
}
