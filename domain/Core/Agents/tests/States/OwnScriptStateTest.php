<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Drivers\Enums\HookDecision;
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
use Domain\Core\Agents\States\OwnScriptState;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;

#[StateTest(OwnScriptState::class)]
final class OwnScriptStateTest extends EngineTestCase
{
    /**
     * The folder the agent works in.
     */
    private const string FOLDER = '/work/shop';

    /**
     * A script the agent wrote with an edit tool.
     */
    private const string OWN_FILE = '/work/shop/count.py';

    /**
     * The line that runs it.
     */
    private const string OWN_RUN = 'python3 count.py';

    /**
     * The agent whose hooks are called.
     */
    private string $agentId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->agentId = $this->agentActor()->actorId();
    }

    public function test_the_first_script_of_an_agents_own_is_held_once_and_runs_when_it_is_asked_for_again(): void
    {
        $this->startSession();
        $this->recordChange(self::OWN_FILE, FileChangeType::Create);

        $held = $this->shell(self::OWN_RUN);

        $this->assertSame(HookDecision::Deny, $held->decision);
        $this->assertSame(__('agents.prompts.own_script'), $held->reason->get());
        $this->assertNotSame(HookDecision::Deny, $this->shell(self::OWN_RUN)->decision);
        $this->assertNotSame(HookDecision::Deny, $this->shell(self::programOf(40))->decision);
    }

    public function test_a_script_written_by_the_shell_is_the_agents_own_in_the_same_line_and_in_a_later_one(): void
    {
        $this->startSession();

        $this->assertNotSame(HookDecision::Deny, $this->shell("cat > /tmp/count.py <<'E'\nprint(1)\nE")->decision);
        $this->assertSame(HookDecision::Deny, $this->shell('python3 /tmp/count.py')->decision);

        $this->startSession();

        $written = "cat > count.sh <<'E'\nls\nE\nsh count.sh";

        $this->assertSame(HookDecision::Deny, $this->shell($written)->decision);
    }

    public function test_a_script_run_in_a_container_is_the_agents_own_when_it_wrote_a_file_with_the_name(): void
    {
        $this->startSession();
        $this->recordChange(self::OWN_FILE, FileChangeType::Create);

        $this->assertSame(HookDecision::Deny, $this->shell('docker exec shop python3 /app/count.py')->decision);
    }

    public function test_a_program_inside_a_command_is_held_from_the_number_of_lines_that_is_set(): void
    {
        $this->startSession();

        $lines = $this->app->make(Settings::class)->numberOf(OwnScriptState::LINES);

        $this->assertNotSame(HookDecision::Deny, $this->shell(self::programOf($lines - 1))->decision);
        $this->assertSame(HookDecision::Deny, $this->shell(self::programOf($lines))->decision);
    }

    #[TestWith(['git status'])]
    #[TestWith(['python3 tools/existing.py'])]
    #[TestWith(['python3 edited.py'])]
    #[TestWith(["python3 -c 'print(1)'"])]
    public function test_a_command_and_a_script_the_agent_did_not_make_run_at_once(string $line): void
    {
        $this->startSession();
        $this->recordChange('edited.py', FileChangeType::Update);

        $this->assertNotSame(HookDecision::Deny, $this->shell($line)->decision);
    }

    public function test_the_question_names_the_commands_of_the_project_the_agent_works_in(): void
    {
        $this->startSession(['Makefile' => "seed:\n\t./seed\nreset:\n\t./reset\n"]);

        $reason = $this->shell(self::programOf(10))->reason->get();

        $this->assertStringContainsString('`make seed`, `make reset`', $reason);
        $this->assertStringNotContainsString('composer', $reason);
    }

    public function test_an_agent_is_asked_again_after_a_compaction(): void
    {
        $this->startSession();
        $this->shell(self::programOf(10));
        $this->startSession(source: 'compact');

        $this->assertSame(HookDecision::Deny, $this->shell(self::programOf(10))->decision);
    }

    public function test_a_native_child_is_asked_for_itself(): void
    {
        $this->startSession();

        $child = ['agent_id' => 'a63b'];

        $this->assertSame(HookDecision::Deny, $this->shell(self::programOf(10))->decision);
        $this->assertSame(HookDecision::Deny, $this->shell(self::programOf(10), $child)->decision);
        $this->assertNotSame(HookDecision::Deny, $this->shell(self::programOf(10), $child)->decision);

        $this->startSession(source: 'compact', payload: $child);

        $this->assertSame(HookDecision::Deny, $this->shell(self::programOf(10), $child)->decision);
        $this->assertNotSame(HookDecision::Deny, $this->shell(self::programOf(10))->decision);
    }

    public function test_a_tool_of_the_journal_is_never_held(): void
    {
        $this->startSession();

        $call = new HookCall(
            'PreToolUse',
            ['cwd' => self::FOLDER],
            ToolType::Journal,
            toolName: new Some('mcp__journal__processes_start'),
            shellCall: new Some(ShellCall::requested('toolu_1', self::programOf(40))),
            toolSummary: None::create(),
        );

        $this->assertNotSame(HookDecision::Deny, $this->dispatch(new ListenHookCommand($this->agentId, $call))->decision);
    }

    public function test_nothing_is_held_while_the_setting_is_off(): void
    {
        $this->dispatch(new UpdateSettingCommand(OwnScriptState::ASKS, false));
        $this->startSession();

        $this->assertNotSame(HookDecision::Deny, $this->shell(self::programOf(40))->decision);
    }

    #[TestWith(['own_script'])]
    #[TestWith(['own_script_with_commands'])]
    #[TestWith(['own_script_more'])]
    public function test_the_text_itself_names_no_command_and_nothing_of_the_journal(string $key): void
    {
        $text = __("agents.prompts.{$key}");

        $this->assertDoesNotMatchRegularExpression('/`|\b(journal|composer|npm|npx|yarn|pnpm|php|artisan|make|just|cargo|poetry|python\d?|git|test|tests|affected|processes_\w+)\b/i', $text);
    }

    /**
     * A line that gives an interpreter a program of so many lines.
     */
    private static function programOf(int $lineCount): string
    {
        return "python3 - <<'E'\n".str_repeat("print(1)\n", $lineCount).'E';
    }

    /**
     * Starts a session of the agent, or of a native child of it.
     *
     * @param  array<string, string>  $manifests
     * @param  string  $source
     * @param  array<string, string>  $payload
     */
    private function startSession(array $manifests = [], string $source = 'startup', array $payload = []): void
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
    }

    /**
     * The answer to the agent asking to run the line.
     *
     * @param  string  $line
     * @param  array<string, string>  $payload
     * @return HookResponse
     */
    private function shell(string $line, array $payload = []): HookResponse
    {
        $call = new HookCall(
            'PreToolUse',
            [...$payload, 'cwd' => self::FOLDER],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some(ShellCall::requested((string) Str::ulid(), $line)),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($this->agentId, $call));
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

        $changes = RecordFileChangesData::new([new FileChangeData($path, $type, 1, 0, [])]);

        $this->dispatch(new RecordFileChangesCommand($run->id, $changes));
    }
}
