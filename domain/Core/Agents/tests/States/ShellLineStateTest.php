<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Settings\Settings;
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Commands\LearnShellClassification\LearnShellClassificationCommand;
use App\Engine\Shell\Data\LearnShellClassificationData;
use App\Engine\Shell\Models\Support\ShapeClassificationSchemaBuilder;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\Tools\LearnShellClassificationTool;
use Domain\Core\Agents\States\ShellLineState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Str;
use PhpOption\None;
use PhpOption\Some;

#[StateTest(ShellLineState::class)]
final class ShellLineStateTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * The sample wrapped pipeline.
     */
    private const string SAMPLE_WRAPPED_PIPELINE = '/^cd src && journal-segment (\w+) npm test \| journal-segment (\w+) tee log\.txt$/';

    /**
     * The sample npm ci.
     */
    private const string SAMPLE_NPM_CI = 'npm ci';

    /**
     * The sample npm test.
     */
    private const string SAMPLE_NPM_TEST = 'npm test';

    /**
     * The sample cat notes.
     */
    private const string SAMPLE_CAT_NOTES = 'cat notes.md';

    /**
     * The sample unknown command.
     */
    private const string SAMPLE_UNKNOWN_COMMAND = '`zork --fast build/out`';

    /**
     * The reused driver id.
     */
    private const string REUSED_DRIVER_ID = 'toolu_7';

    public function test_a_requested_shell_line_runs_each_segment_inside_the_wrapper(): void
    {
        $actorId = $this->agentActor()->getKey();

        $reply = $this->shellRequestOf($actorId, 'toolu_1', 'cd src && npm test | tee log.txt');

        $this->assertMatchesRegularExpression(
            self::SAMPLE_WRAPPED_PIPELINE,
            $reply->shellCommand->get(),
        );
    }

    public function test_the_wrapped_segments_are_kept_for_the_actor_in_line_order(): void
    {
        $actorId = $this->agentActor()->getKey();

        $reply = $this->shellRequestOf($actorId, 'toolu_2', 'npm ci && npm test');

        $segments = $this->app->make(ShellSegmentCache::class)->segmentsOf('toolu_2');

        $this->assertSame([
            self::SAMPLE_NPM_CI,
            self::SAMPLE_NPM_TEST,
        ], array_map(fn ($segment) => $segment->text, $segments));

        $this->assertStringContainsString($segments[1]->id, $reply->shellCommand->get());
        $this->assertSame($actorId, $this->app->make(ShellSegmentCache::class)->actorOf($segments[0]->id)->get());
    }

    public function test_a_line_with_nothing_to_wrap_is_left_as_requested(): void
    {
        $actorId = $this->agentActor()->getKey();

        $reply = $this->shellRequestOf($actorId, 'toolu_3', 'cd src');

        $this->assertTrue($reply->shellCommand->isEmpty());
        $this->assertSame([], $this->app->make(ShellSegmentCache::class)->segmentsOf('toolu_3'));
    }

    public function test_a_tool_that_is_not_the_shell_is_left_as_requested(): void
    {
        $actorId = $this->agentActor()->getKey();
        $call = new HookCall('PreToolUse', 'Read', None::create(), [], ToolType::Read, None::create());

        $reply = $this->dispatch(new ListenHookCommand($actorId, $call));

        $this->assertTrue($reply->shellCommand->isEmpty());
    }

    public function test_a_command_the_journal_cannot_classify_is_requested_once(): void
    {
        $actorId = $this->agentActor()->getKey();

        $this->app->make(ShapeClassificationSchemaBuilder::class)->rebuild();

        $this->shellRequestOf($actorId, 'toolu_4', 'zork --fast build/out');

        $first = $this->shellFinishOf($actorId, 'toolu_4', 'zork --fast build/out');

        $this->shellRequestOf($actorId, 'toolu_5', 'zork --fast other/out');

        $again = $this->shellFinishOf($actorId, 'toolu_5', 'zork --fast other/out');

        $this->assertStringContainsString(self::SAMPLE_UNKNOWN_COMMAND, $first->context);
        $this->assertStringContainsString(LearnShellClassificationTool::NAME, $first->context);
        $this->assertSame('', $again->context);
    }

    public function test_tools_are_refused_once_the_allowed_uses_pass_without_a_classification(): void
    {
        $actorId = $this->agentActor()->getKey();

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
        $actorId = $this->agentActor()->getKey();

        $this->app->make(ShapeClassificationSchemaBuilder::class)->rebuild();

        $limit = $this->app->make(Settings::class)->numberOf(ShellLineState::TOOL_USES_BEFORE_CLASSIFYING);

        foreach (range(1, $limit) as $use) {
            $this->shellRequestOf($actorId, "toolu_{$use}", 'zork --fast build/out');
        }

        $data = LearnShellClassificationData::from(['segment' => 'zork --fast build/out', 'actions' => [Action::Read]]);

        $this->asActor($actorId, fn () => $this->dispatch(new LearnShellClassificationCommand($data)));

        $this->assertSame(HookDecision::Neutral, $this->shellRequestOf($actorId, 'toolu_9', 'ls')->decision);
    }

    public function test_the_kept_segments_read_as_written_in_the_agents_working_folder(): void
    {
        $actorId = $this->agentActor()->getKey();
        $shell = ShellCall::requested('toolu_6', 'cat /work/app/notes.md');
        $call = new HookCall('PreToolUse', 'Bash', new Some($shell), ['cwd' => '/work/app'], ToolType::Shell, None::create());

        $this->dispatch(new ListenHookCommand($actorId, $call));

        $segment = $this->app->make(ShellSegmentCache::class)->segmentsOf('toolu_6')[0];

        $this->assertSame(self::SAMPLE_CAT_NOTES, $segment->text);
    }

    public function test_two_requests_with_one_driver_id_keep_their_segments_apart_under_the_journals_ids(): void
    {
        $actorId = $this->agentActor()->getKey();

        $first = $this->identifiedRequestOf($actorId, self::SAMPLE_NPM_CI);
        $second = $this->identifiedRequestOf($actorId, self::SAMPLE_NPM_TEST);

        $segments = $this->app->make(ShellSegmentCache::class);
        $firstSegments = $segments->segmentsOf($first);

        $this->assertSame([self::SAMPLE_NPM_CI], array_map(fn ($segment) => $segment->text, $firstSegments));
        $this->assertSame([self::SAMPLE_NPM_TEST], array_map(fn ($segment) => $segment->text, $segments->segmentsOf($second)));
        $this->assertSame($first, $firstSegments[0]->callId);
        $this->assertSame([], $segments->segmentsOf(self::REUSED_DRIVER_ID));
    }

    /**
     * Asks to run a shell line under the reused driver id, with the id the journal gives a hook request, and gives that
     * id.
     */
    private function identifiedRequestOf(string $actorId, string $command): string
    {
        $hookId = (string) Str::ulid();
        $shell = ShellCall::requested(self::REUSED_DRIVER_ID, $command);
        $payload = ['tool_use_id' => self::REUSED_DRIVER_ID];
        $call = new HookCall('PreToolUse', 'Bash', new Some($shell), $payload, ToolType::Shell, None::create());

        $this->dispatch(new ListenHookCommand($actorId, $call->withHookId($hookId)));

        return $hookId;
    }

    /**
     * The answer to the actor's program telling that a shell line finished.
     */
    private function shellFinishOf(string $actorId, string $toolCallId, string $command): HookResponse
    {
        $shell = ShellCall::requested($toolCallId, $command);
        $call = new HookCall('PostToolUse', 'Bash', new Some($shell), [], ToolType::Shell, None::create());

        return $this->dispatch(new ListenHookCommand($actorId, $call));
    }

    /**
     * The answer to the actor's program asking to run a shell line.
     */
    private function shellRequestOf(string $actorId, string $toolCallId, string $command): HookResponse
    {
        $shell = ShellCall::requested($toolCallId, $command);
        $call = new HookCall('PreToolUse', 'Bash', new Some($shell), [], ToolType::Shell, None::create());

        return $this->dispatch(new ListenHookCommand($actorId, $call));
    }
}
