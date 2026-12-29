<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesCommand;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Commands\ListenHooks\ListenHooksCommand;
use Domain\Core\Agents\States\ScriptPromptState;
use Domain\Core\Agents\Tests\Support\ReadsOverview;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScriptPromptState::class)]
final class ScriptPromptStateTest extends EngineTestCase
{
    use ReadsOverview;
    use SeedsAccounts;

    /**
     * The folder the agent works in.
     */
    private const string FOLDER = '/work/shop';

    /**
     * A script the agent wrote with an edit tool.
     */
    private const string CREATED_FILE = '/work/shop/count.py';

    /**
     * The line that runs it.
     */
    private const string CREATED_SCRIPT_RUN = 'python3 count.py';

    /**
     * The agent whose hooks are called.
     */
    private string $agentId;

    /**
     * The same agent, as who reads its overview.
     */
    private Actor $agent;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->agent = $this->agentActor();
        $this->agentId = $this->agent->actorId();
    }

    public function test_the_first_script_of_an_agents_own_runs_with_one_line_beside_it(): void
    {
        $this->startAgentSession();

        $this->recordChange(self::CREATED_FILE, FileChangeType::Create);

        $response = $this->shell(self::CREATED_SCRIPT_RUN);

        $this->assertFalse($response->decision->isRefusal());
        $this->assertSame(__('agents.prompts.own_script'), $response->context->get());
        $this->assertFalse(self::isReminded($this->shell(self::CREATED_SCRIPT_RUN)));
        $this->assertFalse(self::isReminded($this->shell(self::inlineScript(40))));
    }

    public function test_the_line_goes_along_with_the_next_tool_when_the_command_got_its_response_before(): void
    {
        $this->startAgentSession();

        $script = self::callOf(self::inlineScript(40))->withHookId((string) Str::ulid())->withGivenResponse([]);

        $this->dispatch(new ListenHooksCommand($this->agentId, [$script]));

        $this->assertTrue(self::isReminded($this->shell('ls')));
        $this->assertFalse(self::isReminded($this->shell('ls')));
    }

    public function test_a_script_written_by_the_shell_is_the_agents_own_in_the_same_line_and_in_a_later_one(): void
    {
        $this->startAgentSession();

        $write = "cat > /tmp/count.py <<'E'\nprint(1)\nE";

        $this->assertFalse(self::isReminded($this->shell($write)));
        $this->shell("journal-command-executor segment-1 {$write}", event: 'PostToolUse');
        $this->assertTrue(self::isReminded($this->shell('python3 /tmp/count.py')));

        $this->startAgentSession();

        $written = "cat > count.sh <<'E'\nls\nE\nsh count.sh";

        $this->assertTrue(self::isReminded($this->shell($written)));
    }

    public function test_a_failed_shell_write_is_not_remembered(): void
    {
        $this->startAgentSession();

        $write = 'echo code > count.py';

        $this->shell($write);
        $this->shell($write, event: 'PostToolUse', isFailure: true);

        $this->assertFalse(self::isReminded($this->shell(self::CREATED_SCRIPT_RUN)));
    }

    public function test_repeated_writes_to_one_path_keep_the_other_recent_paths(): void
    {
        $this->startAgentSession();

        $this->shell('echo code > count.py', event: 'PostToolUse');

        $writes = array_fill(0, 21, 'echo text >> notes.txt');
        $line = implode('; ', $writes);

        $this->shell($line, event: 'PostToolUse');

        $this->assertTrue(self::isReminded($this->shell(self::CREATED_SCRIPT_RUN)));
    }

    public function test_a_script_run_in_a_container_is_the_agents_own_when_it_wrote_a_file_with_the_name(): void
    {
        $this->startAgentSession();
        $this->recordChange(self::CREATED_FILE, FileChangeType::Create);

        $this->assertTrue(self::isReminded($this->shell('docker exec shop python3 /app/count.py')));
    }

    public function test_compaction_keeps_file_creations_in_scope_until_a_new_session_starts(): void
    {
        $this->startAgentSession();
        $this->recordChange(self::CREATED_FILE, FileChangeType::Create);
        $this->travel(2)->seconds();
        $this->startAgentSession(source: 'compact');

        $this->assertTrue(self::isReminded($this->shell(self::CREATED_SCRIPT_RUN)));

        $this->startAgentSession();

        $this->assertFalse(self::isReminded($this->shell(self::CREATED_SCRIPT_RUN)));
    }

    public function test_a_program_inside_a_command_is_named_from_the_number_of_lines_that_is_set(): void
    {
        $this->startAgentSession();

        $this->assertDatabaseHas('actor_frames', [
            'actor_id' => $this->agentId,
            'type' => 'agents.own_script',
        ]);

        $settings = $this->app->make(Settings::class);

        $this->assertTrue($settings->switchOf(ScriptPromptState::ENABLED));
        $this->assertSame(10, $settings->numberOf(ScriptPromptState::LINES));

        $this->dispatch(new UpdateSettingCommand(ScriptPromptState::LINES, 3));

        $this->assertFalse(self::isReminded($this->shell(self::inlineScript(2))));
        $this->assertTrue(self::isReminded($this->shell(self::inlineScript(3))));
    }

    #[TestWith(['git status'])]
    #[TestWith(['python3 edited.py'])]
    #[TestWith(["python3 -c 'print(1)'"])]
    #[TestWith(['python3 tools/existing.py'])]
    public function test_a_command_and_a_script_the_agent_did_not_make_run_without_a_line(string $line): void
    {
        $this->startAgentSession();
        $this->recordChange('edited.py', FileChangeType::Update);

        $this->assertFalse(self::isReminded($this->shell($line)));
    }

    public function test_the_line_names_the_commands_of_the_project_the_agent_works_in(): void
    {
        $this->startAgentSession(['Makefile' => "seed:\n\t./seed\nreset:\n\t./reset\n"]);

        $reason = $this->shell(self::inlineScript(10))->context->get();

        $this->assertStringContainsString('`make seed`, `make reset`', $reason);
        $this->assertStringNotContainsString('composer', $reason);
    }

    public function test_an_agent_is_reminded_again_after_a_compaction(): void
    {
        $this->startAgentSession();

        $script = self::inlineScript(10);

        $this->shell($script);
        $this->startAgentSession(source: 'compact');

        $this->assertTrue(self::isReminded($this->shell($script)));
    }

    public function test_a_native_child_is_reminded_for_itself(): void
    {
        $this->startAgentSession();

        $child = ['agent_id' => 'a63b'];
        $script = self::inlineScript(10);

        $this->assertTrue(self::isReminded($this->shell($script)));
        $this->assertTrue(self::isReminded($this->shell($script, $child)));
        $this->assertFalse(self::isReminded($this->shell($script, $child)));

        $this->startAgentSession(source: 'compact');

        $this->assertFalse(self::isReminded($this->shell($script, $child)));
        $this->assertTrue(self::isReminded($this->shell($script)));

        $this->startAgentSession(source: 'compact', payload: $child);

        $this->assertTrue(self::isReminded($this->shell($script, $child)));
        $this->assertFalse(self::isReminded($this->shell($script)));
    }

    public function test_a_tool_of_the_journal_gets_no_line(): void
    {
        $this->startAgentSession();

        $call = new HookCall(
            'PreToolUse',
            ['cwd' => self::FOLDER],
            ToolType::Journal,
            toolName: new Some('mcp__journal__processes_start'),
            shellCall: new Some(ShellCall::requested('toolu_1', self::inlineScript(40))),
            toolSummary: None::create(),
        );

        $response = $this->dispatch(new ListenHookCommand($this->agentId, $call));

        $this->assertFalse(self::isReminded($response));
    }

    public function test_no_line_is_sent_while_the_setting_is_off(): void
    {
        $this->dispatch(new UpdateSettingCommand(ScriptPromptState::ENABLED, false));
        $this->startAgentSession();

        $this->assertFalse(self::isReminded($this->shell(self::inlineScript(40))));
    }

    #[TestWith(['own_script'])]
    #[TestWith(['own_script_more'])]
    #[TestWith(['own_script_with_commands'])]
    public function test_the_text_itself_names_no_command_and_nothing_of_the_journal(string $key): void
    {
        $text = __("agents.prompts.{$key}");

        $commands = 'composer|npm|npx|yarn|pnpm|php|artisan|make|just|cargo|poetry|python\d?|git|test|tests';
        $journalTerms = 'journal|affected|processes_\w+';

        $this->assertDoesNotMatchRegularExpression("/`|\b({$commands}|{$journalTerms})\b/i", $text);
    }

    /**
     * Whether the answer has the line about a script of the agent's own.
     */
    private static function isReminded(HookResponse $response): bool
    {
        $start = strtok(__('agents.prompts.own_script'), '.');

        return $response->context
            ->filter(str_contains(?, $start))
            ->isDefined();
    }

    /**
     * A line that gives an interpreter a program of so many lines.
     */
    private static function inlineScript(int $lineCount): string
    {
        return "python3 - <<'E'\n".str_repeat("print(1)\n", $lineCount).'E';
    }

    /**
     * Starts a session of the agent, or of a native child of it, which then reads its overview.
     *
     * @param  array<string, string>  $manifests
     * @param  string  $source
     * @param  array<string, string>  $payload
     */
    private function startAgentSession(array $manifests = [], string $source = 'startup', array $payload = []): void
    {
        $call = new HookCall(
            'SessionStart',
            [
                ...$payload,
                'source' => $source,
                'journal_manifests' => $manifests,
            ],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->dispatch(new ListenHookCommand($this->agentId, $call));
        $this->readOverviewAs($this->agent, $payload);
    }

    /**
     * The answer to the agent asking to run the line.
     *
     * @param  string  $line
     * @param  array<string, string>  $payload
     * @param  string  $event
     * @param  bool  $isFailure
     * @return HookResponse
     */
    private function shell(
        string $line,
        array $payload = [],
        string $event = 'PreToolUse',
        bool $isFailure = false,
    ): HookResponse {
        return $this->dispatch(new ListenHookCommand($this->agentId, self::callOf($line, $payload, $event, $isFailure)));
    }

    /**
     * The hook call of the agent's shell with the line.
     *
     * @param  string  $line
     * @param  array<string, string>  $payload
     * @param  string  $event
     * @param  bool  $isFailure
     * @return HookCall
     */
    private static function callOf(
        string $line,
        array $payload = [],
        string $event = 'PreToolUse',
        bool $isFailure = false,
    ): HookCall {
        return new HookCall(
            $event,
            [
                ...$payload,
                'cwd' => self::FOLDER,
            ],
            ToolType::Shell,
            isFailedTool: $isFailure,
            toolName: new Some('Bash'),
            shellCall: new Some(ShellCall::requested((string) Str::ulid(), $line)),
            toolSummary: None::create(),
        );
    }

    /**
     * Records that a run of the agent changed the file.
     */
    private function recordChange(string $path, FileChangeType $type): void
    {
        $run = $this->dispatch(new CreateDriverRunCommand(
            $this->agentId,
            'chat',
            DriverRun::hashOf('token'),
            StreamJsonDriver::class,
            workingFolder: Option::fromValue(self::FOLDER),
        ));

        $data = RecordFileChangesData::new([new FileChangeData($path, $type, 1, 0, [])]);

        $this->dispatch(new RecordFileChangesCommand($run->id, $data));
    }
}
