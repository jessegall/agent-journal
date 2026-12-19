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
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Commands\LearnShellClassification\LearnShellClassificationCommand;
use App\Engine\Shell\Data\LearnShellClassificationData;
use App\Engine\Shell\Models\Support\ShapeClassificationSchemaBuilder;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\Tools\LearnShellClassificationTool;
use Domain\Core\Agents\States\ClassifyCommandsState;
use Domain\Core\Agents\States\ShellLineState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;

#[StateTest(ClassifyCommandsState::class)]
final class ClassifyCommandsStateTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * The sample unknown command.
     */
    private const string SAMPLE_UNKNOWN_COMMAND = '`zork --fast build/out`';

    /**
     * The reused driver id.
     */
    private const string REUSED_DRIVER_ID = 'toolu_7';

    public function test_a_command_the_journal_cannot_classify_is_requested_once(): void
    {
        $actorId = $this->agentActor()->actorId();

        $this->app->make(ShapeClassificationSchemaBuilder::class)->rebuild();

        $this->shellRequestOf($actorId, 'toolu_4', 'zork --fast build/out');

        $first = $this->shellFinishOf($actorId, 'toolu_4', 'zork --fast build/out');

        $this->shellRequestOf($actorId, 'toolu_5', 'zork --fast other/out');

        $again = $this->shellFinishOf($actorId, 'toolu_5', 'zork --fast other/out');

        $this->assertStringContainsString(self::SAMPLE_UNKNOWN_COMMAND, $first->context->getOrElse(''));
        $this->assertStringContainsString(LearnShellClassificationTool::NAME, $first->context->getOrElse(''));
        $this->assertTrue($again->context->isEmpty());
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
        $this->assertStringContainsString(self::SAMPLE_UNKNOWN_COMMAND, $replies[$limit]->reason->get());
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

    /**
     * The answer to the actor's program telling that a shell line finished.
     */
    private function shellFinishOf(string $actorId, string $toolCallId, string $command): HookResponse
    {
        $shell = ShellCall::requested($toolCallId, $command);

        $call = new HookCall(
            'PostToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some($shell),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($actorId, $call));
    }

    /**
     * The answer to the actor's program asking to run a shell line.
     */
    private function shellRequestOf(string $actorId, string $toolCallId, string $command): HookResponse
    {
        $shell = ShellCall::requested($toolCallId, $command);

        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some($shell),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($actorId, $call));
    }
}
