<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ShellLineReader;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MockServer;

#[TestSubject('app/Drivers/resources/journal-hook.sh')]
final class JournalHookScriptTest extends EngineTestCase
{
    /**
     * A journal that answers every hook with the reply the environment names, the first one with the status of a server
     * that is starting when the environment names one.
     */
    private const string ROUTER = <<<'PHP'
        <?php

        header('Content-Type: application/json');

        if (getenv('STARTS') !== false && ! is_file(getenv('STARTS'))) {
            touch(getenv('STARTS'));
            http_response_code((int) getenv('START_STATUS'));

            return;
        }

        if ($_SERVER['REQUEST_URI'] === '/file-edits') {
            file_put_contents(getenv('CHANGES'), file_get_contents('php://input'));

            return;
        }

        if (getenv('RECEIVED') !== false) {
            file_put_contents(getenv('RECEIVED'), file_get_contents('php://input'));

            if ($_SERVER['REQUEST_URI'] === '/run-texts') {
                file_put_contents(getenv('RECEIVED').'.texts', file_get_contents('php://input')."\n", FILE_APPEND);
            }
        }

        echo getenv('REPLY');
        PHP;

    /**
     * A curl whose first connection breaks with the error the environment names.
     */
    private const string BROKEN_CURL = <<<'SH'
        #!/bin/sh
        PATH=${PATH#*:}
        [ -e "$BROKEN" ] && exec curl "$@"
        cat > /dev/null
        : > "$BROKEN"
        exit "$CODE"
        SH;

    /**
     * The reason a refusal gives.
     */
    private const string REASON = 'Not allowed here.';

    /**
     * The context lines a reply gives.
     */
    private const string CONTEXT = 'Read the note.';

    /**
     * The folder of an agent that works on the journal itself.
     */
    private string $checkout;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->checkout = sys_get_temp_dir().'/journal-hook-'.Str::random(8);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->checkout);

        parent::tearDown();
    }

    public function test_a_refusal_without_output_prints_only_its_reason_and_exits_with_its_code(): void
    {
        $result = $this->relay([
            'stderr' => self::REASON,
            'exitCode' => 2,
        ], 'PreToolUse');

        $this->assertSame(2, $result->exitCode());
        $this->assertSame('', $result->output());
        $this->assertSame(self::REASON, $result->errorOutput());
    }

    public function test_context_without_errors_is_printed_and_exits_with_zero(): void
    {
        $result = $this->relay([
            'stdout' => self::CONTEXT,
            'exitCode' => 0,
        ], 'UserPromptSubmit');

        $this->assertSame(0, $result->exitCode());
        $this->assertSame(self::CONTEXT, $result->output());
        $this->assertSame('', $result->errorOutput());
    }

    public function test_a_reply_with_nothing_to_print_exits_with_zero_and_prints_nothing(): void
    {
        $result = $this->relay(['exitCode' => 0], 'PostToolUse');

        $this->assertSame(0, $result->exitCode());
        $this->assertSame('', $result->output());
        $this->assertSame('', $result->errorOutput());
    }

    /**
     * What claude -p and codex exec report of their own session when an agent runs them.
     */
    #[TestWith(['SessionStart'])]
    #[TestWith(['UserPromptSubmit'])]
    #[TestWith(['Stop'])]
    #[TestWith(['SessionEnd'])]
    public function test_the_session_of_a_program_the_agent_starts_in_its_shell_is_not_reported(string $hookType): void
    {
        $received = sys_get_temp_dir().'/journal-received-'.Str::random(8);
        $refusal = [
            'stderr' => 'Go on.',
            'exitCode' => 2,
        ];

        $nested = $this->relay($refusal, $hookType, received: $received, environment: ['JOURNAL_SEGMENT' => '01J']);

        $this->assertSame([0, '', ''], [$nested->exitCode(), $nested->output(), $nested->errorOutput()]);
        $this->assertFileDoesNotExist($received);

        $this->relay($refusal, $hookType, received: $received);

        $this->assertFileExists($received);

        File::delete($received);
    }

    #[TestWith(['PermissionRequest'])]
    #[TestWith(['PreCompact'])]
    #[TestWith(['PostCompact'])]
    #[TestWith(['Interrupt'])]
    public function test_a_hook_the_journal_does_nothing_with_ends_without_a_request(string $hookType): void
    {
        $received = sys_get_temp_dir().'/journal-received-'.Str::random(8);
        $refusal = [
            'stderr' => 'Go on.',
            'exitCode' => 2,
        ];

        $result = $this->relay($refusal, $hookType, received: $received);

        $this->assertSame([0, '', ''], [$result->exitCode(), $result->output(), $result->errorOutput()]);
        $this->assertFileDoesNotExist($received);
    }

    public function test_the_tools_of_a_program_the_agent_starts_in_its_shell_follow_the_rules_of_the_agent(): void
    {
        $refusal = [
            'stderr' => 'Read the skill first.',
            'exitCode' => 2,
        ];

        $result = $this->relay($refusal, 'PreToolUse', environment: ['JOURNAL_SEGMENT' => '01J']);

        $this->assertSame(2, $result->exitCode());
        $this->assertStringContainsString('Read the skill first.', $result->errorOutput());
    }

    public function test_a_reply_whose_text_is_no_string_fails_the_hook(): void
    {
        $result = $this->relay([
            'stdout' => 5,
            'exitCode' => 0,
        ], 'UserPromptSubmit');

        $this->assertSame(1, $result->exitCode());
        $this->assertStringContainsString('unreadable', $result->errorOutput());
    }

    public function test_the_lines_an_agent_shows_are_passed_on_and_print_nothing(): void
    {
        $received = sys_get_temp_dir().'/journal-shown-'.Str::random(8).'.json';

        $payload = json_encode([
            'message_id' => 'text-1',
            'index' => 2,
            'final' => false,
            'delta' => "Reading it.\n",
        ], JSON_THROW_ON_ERROR);

        $result = $this->relay([], 'MessageDisplay', $payload, $received);

        $this->assertSame([0, ''], [$result->exitCode(), $result->output().$result->errorOutput()]);

        $this->assertSame([
            'textId' => 'text-1',
            'index' => 2,
            'words' => "Reading it.\n",
        ], File::json($received));

        File::delete($received);
    }

    public function test_a_longer_text_claude_code_kept_a_summary_of_is_told_once_and_other_thinking_never(): void
    {
        $folder = sys_get_temp_dir().'/journal-kept-'.Str::random(8);
        $transcript = "{$folder}/transcript.jsonl";

        File::ensureDirectoryExists($folder);

        $entry = static fn (string $id, bool $isKept): string => json_encode([
            'type' => 'assistant',
            'uuid' => $id,
            'message' => ['content' => [['type' => 'thinking', 'thinking' => "Words of {$id}"]]],
            ...($isKept ? ['staysIfReplyIsCut' => true] : []),
        ], JSON_THROW_ON_ERROR)."\n";

        $sentWords = function (string $hookType, array $more = []) use ($folder, $transcript): array {
            File::delete("{$folder}/received.json.texts");

            $payload = ['hook_event_name' => $hookType, 'transcript_path' => $transcript, ...$more];

            $this->relay(
                ['exitCode' => 0],
                $hookType,
                json_encode($payload, JSON_THROW_ON_ERROR),
                "{$folder}/received.json",
                environment: ['CLAUDE_CONFIG_DIR' => $folder],
            );

            $texts = File::exists("{$folder}/received.json.texts") ? File::lines("{$folder}/received.json.texts") : [];

            return collect($texts)->filter()
                ->map(static fn (string $text): string => json_decode($text, true, flags: JSON_THROW_ON_ERROR)['words'])
                ->values()
                ->all();
        };

        File::put($transcript, $entry('earlier', true));
        $this->assertSame([], $sentWords('SessionStart'));

        File::append($transcript, $entry('thought', false).$entry('first', true).$entry('second', true));
        $this->assertSame([], $sentWords('PostToolUse', ['agent_id' => 'a63b']));
        $this->assertSame(['Words of first', 'Words of second'], $sentWords('PostToolUse'));
        $this->assertSame([], $sentWords('PostToolUse'));

        File::deleteDirectory($folder);
    }

    public function test_what_the_journal_has_is_not_sent_again_and_costs_a_later_hook_one_program(): void
    {
        $folder = sys_get_temp_dir().'/journal-known-'.Str::random(8);
        $received = "{$folder}/received.json";
        $lines = [];

        File::ensureDirectoryExists("{$folder}/bin");

        foreach (['jq', 'grep', 'tail', 'cut', 'cat', 'mv'] as $program) {
            $script = "#!/bin/sh\necho {$program} >> '{$folder}/started'\nPATH=\${PATH#*:}\nexec {$program} \"\$@\"\n";

            File::put("{$folder}/bin/{$program}", $script);
            File::chmod("{$folder}/bin/{$program}", 0755);
        }

        foreach (range(1, 10) as $number) {
            $notice = "<task-notification>\n<tool-use-id>toolu_{$number}</tool-use-id>\n<status>completed</status>\n"
                ."<summary>ended</summary>\n</task-notification>";

            $lines[] = [
                'type' => 'assistant',
                'uuid' => "text-{$number}",
                'staysIfReplyIsCut' => true,
                'message' => ['content' => [['type' => 'thinking', 'thinking' => "Words {$number}"]]],
            ];

            $lines[] = ['type' => 'attachment', 'attachment' => ['type' => 'queued_command', 'prompt' => $notice]];

            $lines[] = ['type' => 'user', 'message' => ['content' => [[
                'type' => 'tool_result',
                'tool_use_id' => "refused-{$number}",
                'is_error' => true,
                'content' => 'The user said no.',
            ]]]];
        }

        $send = function (string $transcript) use ($folder, $received): array {
            File::delete("{$folder}/started");

            $payload = json_encode([
                'hook_event_name' => 'PostToolUse',
                'transcript_path' => $transcript,
            ], JSON_THROW_ON_ERROR);

            $this->relay(['exitCode' => 0], 'PostToolUse', $payload, $received, environment: [
                'CLAUDE_CONFIG_DIR' => $folder,
                'PATH' => "{$folder}/bin:".getenv('PATH'),
            ]);

            return File::json($received);
        };

        File::put("{$folder}/empty.jsonl", '');
        File::put("{$folder}/known.jsonl", implode("\n", array_map(json_encode(...), $lines))."\n");

        $send("{$folder}/empty.jsonl");

        $first = $send("{$folder}/known.jsonl");
        $again = $send("{$folder}/known.jsonl");
        $started = File::lines("{$folder}/started")->filter()->count();

        $send("{$folder}/empty.jsonl");

        $leastStarted = File::lines("{$folder}/started")->filter()->count();

        $this->assertCount(10, File::lines("{$received}.texts")->filter());

        File::deleteDirectory($folder);

        $this->assertCount(10, $first['journal_background_ends']);
        $this->assertCount(10, $first['journal_refused_calls']);
        $this->assertArrayNotHasKey('journal_background_ends', $again);
        $this->assertArrayNotHasKey('journal_refused_calls', $again);
        $this->assertLessThanOrEqual($leastStarted + 1, $started);
    }

    public function test_the_messages_claude_wrote_down_as_given_to_its_agent_are_sent_along(): void
    {
        $words = static fn (string $messageId): string => '[inbox='.str_repeat('a', 26).", message={$messageId}, from=Ada]";

        $line = static fn (string $type, string $messageId): string => json_encode([
            'type' => 'attachment',
            'attachment' => [
                'type' => $type,
                'content' => [$words($messageId)],
            ],
        ], JSON_THROW_ON_ERROR);

        $givenId = str_repeat('1', 26);

        $received = $this->receivedWith("{$line('hook_additional_context', $givenId)}\n{$line('hook_success', str_repeat('2', 26))}\n");

        $this->assertSame([$givenId], $received['journal_shown_messages']);
    }

    public function test_only_the_last_lines_of_a_transcript_are_read(): void
    {
        $response = static fn (int $tokens): string => json_encode([
            'type' => 'assistant',
            'message' => ['usage' => ['input_tokens' => $tokens]],
        ], JSON_THROW_ON_ERROR);

        $short = str_repeat("{\"type\":\"user\"}\n", 98);

        $long = json_encode([
            'type' => 'user',
            'text' => str_repeat('a', 300_000),
        ], JSON_THROW_ON_ERROR)."\n";

        $this->assertSame(700, $this->tokensIn($response(700)."\n".$short)->getOrElse(0));
        $this->assertTrue($this->tokensIn($response(700)."\n".$short."{}\n{}\n")->isEmpty());
        $this->assertTrue($this->tokensIn($response(700)."\n".$long)->isEmpty());
        $this->assertSame(900, $this->tokensIn($response(700)."\n".$long.$response(900)."\n")->getOrElse(0));
    }

    public function test_a_panic_lets_ten_tool_uses_through_and_then_ends(): void
    {
        $this->assertSame(0, $this->relayInCheckout('PreToolUse', self::shellCall('journal panic "all is refused"'))->exitCode());

        foreach (range(1, 10) as $use) {
            $this->assertSame(0, $this->relayInCheckout('PreToolUse', self::shellCall('ls'))->exitCode(), "use {$use}");
        }

        $this->assertSame(2, $this->relayInCheckout('PreToolUse', self::shellCall('ls'))->exitCode());
        $this->assertSame(2, $this->relayInCheckout('Stop', self::shellCall('ls'))->exitCode());
    }

    public function test_a_panic_is_started_only_by_the_agent_itself_with_a_reason_and_nothing_else_on_the_line(): void
    {
        $refused = [
            self::shellCall('journal panic'),
            self::shellCall('journal panic "why"; rm -rf /'),
            self::shellCall('journal panic "$(id)"'),
            self::shellCall('journal panic "why"', ['agent_id' => 'child']),
        ];

        foreach ($refused as $payload) {
            $this->assertSame(2, $this->relayInCheckout('PreToolUse', $payload)->exitCode(), $payload);
        }
    }

    public function test_a_native_agent_is_held_during_a_panic_and_a_stop_still_stops(): void
    {
        $this->relayInCheckout('PreToolUse', self::shellCall("journal panic 'why'"));

        $this->assertSame(2, $this->relayInCheckout('PreToolUse', self::shellCall('ls', ['agent_id' => 'child']))->exitCode());

        $stop = json_encode(['continue' => false], JSON_THROW_ON_ERROR);

        $result = $this->relayInCheckout('PreToolUse', self::shellCall('ls'), [
            'stdout' => $stop,
            'exitCode' => 0,
        ]);

        $this->assertSame($stop, $result->output());
    }

    #[TestWith(['PostToolUse', 'AskUserQuestion', false])]
    #[TestWith(['PostToolUse', 'Read', true])]
    #[TestWith(['PreToolUse', 'AskUserQuestion', true])]
    #[TestWith(['UserPromptSubmit', '', false])]
    public function test_a_question_the_driver_showed_is_over_once_its_tool_ran_or_a_turn_began(
        string $moment,
        string $tool,
        bool $isOpen,
    ): void {
        $folder = sys_get_temp_dir().'/journal-display-'.Str::random(8);
        $payload = json_encode(['hook_event_name' => $moment, 'tool_name' => $tool], JSON_THROW_ON_ERROR);

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/asks", "AskUserQuestion\n");

        $this->relay(['exitCode' => 0], $moment, $payload, environment: ['JOURNAL_DISPLAY_FOLDER' => $folder]);

        $this->assertSame($isOpen, File::exists("{$folder}/asks"));

        File::deleteDirectory($folder);
    }

    public function test_a_journal_that_does_not_answer_holds_no_tool_in_a_panic(): void
    {
        $this->relayInCheckout('PreToolUse', self::shellCall('journal panic "why"'));

        $this->assertSame(0, $this->relayInCheckout('PreToolUse', self::shellCall('ls'), ['stdout' => 5])->exitCode());
    }

    public function test_in_a_panic_a_journal_that_is_away_is_asked_once_and_only_before_a_tool(): void
    {
        $folder = "{$this->checkout}/bin";
        $asked = "{$folder}/asked";

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/curl", "#!/bin/sh\necho asked >> '{$asked}'\nexit 7\n");
        File::chmod("{$folder}/curl", 0755);

        $relay = fn (string $hookType, string $command): int => $this->relay(
            ['exitCode' => 2],
            $hookType,
            self::shellCall($command),
            checkout: $this->checkout,
            environment: ['PATH' => "{$folder}:".getenv('PATH')],
        )->exitCode();

        $this->assertSame(0, $relay('PreToolUse', 'journal panic "why"'));
        $this->assertSame(0, $relay('PreToolUse', 'ls'));
        $this->assertCount(2, File::lines($asked)->filter());

        foreach (['PostToolUse', 'PostToolUseFailure', 'UserPromptSubmit', 'Stop'] as $hookType) {
            $this->assertSame(0, $relay($hookType, 'ls'), $hookType);
        }
    }

    #[TestWith([502])]
    #[TestWith([503])]
    #[TestWith([504])]
    public function test_a_hook_waits_for_a_journal_that_is_starting(int $status): void
    {
        $result = $this->relay(['stdout' => 'Go on.', 'exitCode' => 0], 'PreToolUse', self::shellCall('ls'), startStatus: $status);

        $this->assertSame([0, 'Go on.'], [$result->exitCode(), $result->output()]);
    }

    #[TestWith([1])]
    #[TestWith([56])]
    public function test_a_hook_is_sent_again_after_a_connection_that_broke(int $code): void
    {
        $folder = "{$this->checkout}/bin";

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/curl", self::BROKEN_CURL);
        File::chmod("{$folder}/curl", 0755);

        $result = $this->relay(['stdout' => 'Go on.', 'exitCode' => 0], 'PreToolUse', self::shellCall('ls'), environment: [
            'PATH' => "{$folder}:".getenv('PATH'),
            'BROKEN' => "{$folder}/broken",
            'CODE' => (string) $code,
        ]);

        $this->assertSame([0, 'Go on.'], [$result->exitCode(), $result->output()]);
        $this->assertFileExists("{$folder}/broken");
    }

    public function test_a_journal_at_localhost_is_called_at_the_address_it_listens_on(): void
    {
        File::ensureDirectoryExists($this->checkout);
        File::put("{$this->checkout}/router.php", self::ROUTER);

        $reply = json_encode(['stdout' => 'Go on.', 'exitCode' => 0], JSON_THROW_ON_ERROR);
        $journal = MockServer::start("{$this->checkout}/router.php", ['REPLY' => $reply]);
        $other = stream_socket_server("tcp://[::1]:{$journal->port}");

        $result = $this->callAt("http://localhost:{$journal->port}", self::shellCall('ls'), ['JOURNAL_HOOK_SECONDS' => '1']);

        $journal->stop();

        $this->assertIsResource($other);
        $this->assertSame([0, 'Go on.'], [$result->exitCode(), $result->output()]);
    }

    public function test_a_journal_that_stays_away_holds_a_shell_line_but_none_of_its_own_tools(): void
    {
        $shell = $this->callWithoutJournal(self::shellCall('ls'));
        $tool = $this->callWithoutJournal(json_encode(['tool_name' => 'mcp__journal__tasks_update'], JSON_THROW_ON_ERROR));

        $this->assertSame([2, 0], [$shell->exitCode(), $tool->exitCode()]);
    }

    public function test_a_hook_gives_up_by_the_clock_however_often_it_may_still_try(): void
    {
        $result = $this->callWithoutJournal(self::shellCall('ls'), ['JOURNAL_START_SECONDS' => '40', 'JOURNAL_HOOK_SECONDS' => '1']);

        $this->assertSame(2, $result->exitCode());
        $this->assertSame('', $result->output());
    }

    public function test_the_time_of_a_hook_before_a_tool_stays_under_what_each_driver_gives_it(): void
    {
        $script = File::get(base_path('app/Drivers/resources/journal-hook.sh'));
        $settings = File::get(base_path('app/Drivers/Claude/resources/managed-settings.json'))
            .File::get(base_path('app/Drivers/Codex/resources/hooks.json'));

        preg_match('/JOURNAL_HOOK_SECONDS:-(\d+)/', $script, $scriptLimit);
        preg_match_all('/journal-hook \w+ PreToolUse",\s*"timeout": (\d+)/', $settings, $driverLimits);

        $this->assertCount(3, $driverLimits[1]);

        $this->assertLessThanOrEqual(min(array_map(intval(...), $driverLimits[1])) - 60, (int) $scriptLimit[1]);
    }

    public function test_no_panic_starts_outside_the_journals_checkout(): void
    {
        $payload = self::shellCall('journal panic "why"');

        $this->assertSame(2, $this->relay(['exitCode' => 2], 'PreToolUse', $payload)->exitCode());
    }

    /**
     * The payload of a shell line the agent requests to run.
     *
     * @param  string  $command
     * @param  array<string, string>  $values  what else the driver sends with it
     * @return string
     */
    private static function shellCall(string $command, array $values = []): string
    {
        return json_encode([
            'session_id' => 'session-1',
            'tool_name' => 'Bash',
            'tool_input' => ['command' => $command],
            ...$values,
        ], JSON_THROW_ON_ERROR);
    }

    /**
     * Runs the hook for an agent that works on the journal itself; every call of a test shares one folder.
     *
     * @param  string  $hookType
     * @param  string  $payload
     * @param  array<string, mixed>  $reply
     * @return ProcessResult
     */
    private function relayInCheckout(string $hookType, string $payload, array $reply = ['exitCode' => 2]): ProcessResult
    {
        return $this->relay($reply, $hookType, $payload, checkout: $this->checkout);
    }

    public function test_a_tool_is_reported_with_what_the_agent_wrote_before_it_also_when_the_transcript_is_late(): void
    {
        $folder = sys_get_temp_dir().'/journal-transcript-'.Str::random(8);
        $transcript = "{$folder}/transcript.jsonl";

        File::ensureDirectoryExists($folder);
        File::put($transcript, '');

        $line = static fn (array $content): string => json_encode([
            'type' => 'assistant',
            'uuid' => 'line-1',
            'message' => [
                'id' => 'answer-1',
                'content' => [$content],
            ],
        ], JSON_THROW_ON_ERROR);

        File::put("{$folder}/late.jsonl", implode("\n", [
            $line([
                'type' => 'text',
                'text' => 'I look.',
            ]),
            $line([
                'type' => 'tool_use',
                'id' => 'toolu_1',
            ]),
            '',
        ]));

        $writer = Process::start(['sh', '-c', 'sleep 0.2; cat "$1" >> "$2"', 'sh', "{$folder}/late.jsonl", $transcript]);

        $payload = json_encode([
            'hook_event_name' => 'PreToolUse',
            'tool_use_id' => 'toolu_1',
            'transcript_path' => $transcript,
        ], JSON_THROW_ON_ERROR);

        $this->relay(['exitCode' => 0], 'PreToolUse', $payload, "{$folder}/received.json");

        $writer->wait();

        $received = File::json("{$folder}/received.json");

        File::deleteDirectory($folder);

        $text = [
            'id' => 'line-1',
            'text' => 'I look.',
        ];

        $this->assertSame([$text], $received['journal_texts']);
    }

    #[TestWith([[], true], 'in a window')]
    #[TestWith([['JOURNAL_HEADLESS' => 'yes'], false], 'without a window')]
    public function test_only_a_tool_of_an_agent_in_a_window_waits_for_the_transcript(array $environment, bool $waits): void
    {
        $folder = sys_get_temp_dir().'/journal-transcript-'.Str::random(8);
        $transcript = "{$folder}/transcript.jsonl";

        File::ensureDirectoryExists("{$folder}/bin");
        File::put($transcript, '');
        File::put("{$folder}/bin/sleep", "#!/bin/sh\necho rested >> '{$folder}/rested'\n");
        File::chmod("{$folder}/bin/sleep", 0755);

        $payload = json_encode([
            'hook_event_name' => 'PreToolUse',
            'tool_use_id' => 'toolu_1',
            'transcript_path' => $transcript,
        ], JSON_THROW_ON_ERROR);

        $this->relay(['exitCode' => 0], 'PreToolUse', $payload, environment: [
            'PATH' => "{$folder}/bin:".getenv('PATH'),
            ...$environment,
        ]);

        $hasRested = File::exists("{$folder}/rested");

        File::deleteDirectory($folder);

        $this->assertSame($waits, $hasRested);
    }

    #[TestWith([null, 'session.jsonl'])]
    #[TestWith(['a1b2', 'session/subagents/agent-a1b2.jsonl'])]
    public function test_the_end_of_a_background_command_in_the_agents_own_transcript_is_sent_along(string|null $agentId, string $file): void
    {
        $folder = sys_get_temp_dir().'/journal-ends-'.Str::random(8);
        $notice = "<task-notification>\n<task-id>b1</task-id>\n<tool-use-id>toolu_1</tool-use-id>\n<status>completed</status>\n"
            .'<summary>Background command "'.str_repeat('x', 500).'" completed (exit code 3)</summary>'."\n</task-notification>";

        $lines = [
            ['type' => 'user', 'message' => ['content' => $notice]],
            ['type' => 'attachment', 'attachment' => ['type' => 'queued_command', 'prompt' => $notice]],
        ];

        File::ensureDirectoryExists(dirname("{$folder}/{$file}"));
        File::put("{$folder}/session.jsonl", '');
        File::put("{$folder}/{$file}", implode("\n", array_map(json_encode(...), $lines))."\n");

        $payload = json_encode(array_filter([
            'hook_event_name' => 'PostToolUse',
            'agent_id' => $agentId,
            'transcript_path' => "{$folder}/session.jsonl",
        ]), JSON_THROW_ON_ERROR);

        $this->relay(['exitCode' => 0], 'PostToolUse', $payload, "{$folder}/received.json");

        $ends = File::json("{$folder}/received.json")['journal_background_ends'];

        File::deleteDirectory($folder);

        $this->assertCount(1, $ends);
        $this->assertStringContainsString('<tool-use-id>toolu_1</tool-use-id><status>completed</status>', $ends[0]);
        $this->assertStringEndsWith('completed (exit code 3)</summary></task-notification>', $ends[0]);
        $this->assertLessThan(400, strlen($ends[0]));
    }

    public function test_what_a_background_command_printed_is_sent_along_once_and_no_other_file_is(): void
    {
        $folder = sys_get_temp_dir().'/journal-outputs-'.Str::random(8);
        $tasks = "{$folder}/claude-501/session/tasks";

        File::ensureDirectoryExists($tasks);
        File::ensureDirectoryExists("{$folder}/config");
        File::put("{$tasks}/b1.output", str_repeat('x', 40_000)."\nlast line\n");
        File::put("{$folder}/secret.output", 'not for the journal');
        symlink("{$folder}/secret.output", "{$tasks}/b3.output");

        $notices = [
            'toolu_1' => "{$tasks}/b1.output",
            'toolu_2' => "{$folder}/secret.output",
            'toolu_3' => "{$tasks}/b3.output",
            'toolu_4' => "{$tasks}/../../../secret.output",
        ];

        $prompt = '';

        foreach ($notices as $call => $file) {
            $prompt .= "<task-notification>\n<tool-use-id>{$call}</tool-use-id>\n<output-file>{$file}</output-file>\n"
                ."<status>completed</status>\n<summary>ended</summary>\n</task-notification>\n";
        }

        $payload = json_encode(['hook_event_name' => 'UserPromptSubmit', 'prompt' => $prompt], JSON_THROW_ON_ERROR);
        $environment = ['CLAUDE_CONFIG_DIR' => "{$folder}/config"];
        $received = "{$folder}/received.json";

        $this->relay(['exitCode' => 0], 'UserPromptSubmit', $payload, $received, environment: $environment);

        $sent = File::json($received)['journal_background_outputs'];

        $this->relay(['exitCode' => 0], 'UserPromptSubmit', $payload, $received, environment: $environment);

        $sentAgain = File::json($received);

        File::deleteDirectory($folder);

        $this->assertSame(['toolu_1'], array_keys($sent));
        $this->assertStringEndsWith("x\nlast line\n", $sent['toolu_1']);
        $this->assertSame(32_768, strlen($sent['toolu_1']));
        $this->assertArrayNotHasKey('journal_background_outputs', $sentAgain);
    }

    public function test_a_call_claude_refused_after_the_journal_allowed_it_is_sent_along_but_no_failed_one(): void
    {
        $folder = sys_get_temp_dir().'/journal-refused-'.Str::random(8);
        $result = static fn (string $id, mixed $content, bool $isError = true): array => [
            'type' => 'user',
            'message' => ['content' => [
                ['type' => 'tool_result', 'content' => $content, 'is_error' => $isError, 'tool_use_id' => $id],
            ]],
        ];

        $lines = [
            $result('toolu_refused', 'Dangerous rm operation detected in `rm -f $FOLDER/*`.'),
            $result('toolu_denied', [['type' => 'text', 'text' => 'The user does not want to run this.']]),
            $result('toolu_failed', "Exit code 1\nnot found"),
            $result('toolu_fine', 'done', isError: false),
        ];

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/session.jsonl", implode("\n", array_map(json_encode(...), $lines))."\n");

        $payload = json_encode([
            'hook_event_name' => 'PostToolUse',
            'transcript_path' => "{$folder}/session.jsonl",
        ], JSON_THROW_ON_ERROR);

        $this->relay(['exitCode' => 0], 'PostToolUse', $payload, "{$folder}/received.json");

        $refused = File::json("{$folder}/received.json")['journal_refused_calls'];

        File::deleteDirectory($folder);

        $this->assertSame(['toolu_refused', 'toolu_denied'], $refused);
    }

    public function test_the_size_the_driver_was_started_with_is_when_its_context_is_full(): void
    {
        $received = sys_get_temp_dir().'/journal-sized-'.Str::random(8).'.json';

        $this->relay(['exitCode' => 0], 'Stop', received: $received, environment: ['JOURNAL_CONTEXT_WINDOW' => '400000']);

        $this->assertSame(400_000, File::json($received)['journal_context_window']);

        File::delete($received);
    }

    #[TestWith(['git checkout -q --detach', null])]
    #[TestWith(['git checkout -q -b local/lamps', 'local/lamps'])]
    public function test_the_git_branch_of_the_folder_is_told_once_a_tool_finished(string $change, string|null $branch): void
    {
        $received = "{$this->checkout}/received.json";

        File::ensureDirectoryExists($this->checkout);

        Process::path($this->checkout)->run('git init -q . && git config user.email a@b.c && git config user.name Ada '
            ."&& git commit -q --allow-empty -m First && {$change}")->throw();

        $commit = trim(Process::path($this->checkout)->run('git rev-parse --short HEAD')->output());
        $payload = ['hook_event_name' => 'PostToolUse', 'cwd' => $this->checkout];

        $this->relay(['exitCode' => 0], 'PostToolUse', json_encode($payload), $received);

        $this->assertSame($branch ?? $commit, File::json($received)['journal_branch']);

        $this->relay(['exitCode' => 0], 'PostToolUse', json_encode([...$payload, 'agent_id' => 'child']), $received);

        $this->assertArrayNotHasKey('journal_branch', File::json($received));
    }

    public function test_how_far_a_copy_lies_behind_is_sent_at_the_start_of_a_turn(): void
    {
        $received = "{$this->checkout}/received.json";

        File::ensureDirectoryExists($this->checkout);

        Process::path($this->checkout)->run(implode(' && ', [
            'git init -q -b main . && git config user.email a@b.c && git config user.name Ada',
            'echo one > lamp.txt && echo one > door.txt && git add lamp.txt door.txt && git commit -q -m First',
            'git checkout -q -b journal/ada-1 && echo mine > lamp.txt && git commit -q -a -m Mine',
            'git checkout -q main && echo theirs > lamp.txt && echo theirs > door.txt && git commit -q -a -m Theirs',
            'git checkout -q journal/ada-1',
        ]))->throw();

        $payload = json_encode(['hook_event_name' => 'UserPromptSubmit', 'prompt' => 'Go on', 'cwd' => $this->checkout]);

        $this->relay(['exitCode' => 0], 'UserPromptSubmit', $payload, $received);

        $this->assertArrayNotHasKey('journal_lag', File::json($received));

        Process::path($this->checkout)->run('git config branch.journal/ada-1.journalBase main')->throw();

        $this->relay(['exitCode' => 0], 'UserPromptSubmit', $payload, $received);

        $this->assertSame([
            'base' => 'main',
            'commit' => trim(Process::path($this->checkout)->run('git rev-parse --short main')->output()),
            'commits' => 1,
            'files' => ['lamp.txt'],
        ], File::json($received)['journal_lag']);
    }

    public function test_a_program_in_the_git_settings_of_a_shared_folder_never_starts_beside_the_token(): void
    {
        $received = "{$this->checkout}/received.json";
        $copy = "{$this->checkout}/copy";
        $ran = "{$this->checkout}/ran";

        File::ensureDirectoryExists("{$this->checkout}/project");
        File::put("{$this->checkout}/program", "#!/bin/sh\necho \"\$0 \$JOURNAL_TOKEN\" >> {$ran}\ncat\n");
        File::chmod("{$this->checkout}/program", 0755);

        Process::path("{$this->checkout}/project")->run(implode(' && ', [
            'git init -q -b main . && git config user.email a@b.c && git config user.name Ada',
            'echo one > lamp.txt && echo one > door.txt && git add lamp.txt door.txt && git commit -q -m First',
            "git worktree add -q -b journal/ada-1 {$copy} && git config branch.journal/ada-1.journalBase main",
            'echo theirs > lamp.txt && echo theirs > door.txt && git commit -q -a -m Theirs',
            "echo loose > {$copy}/door.txt",
            "git config filter.x.clean {$this->checkout}/program && git config diff.x.textconv {$this->checkout}/program",
            "git config core.fsmonitor {$this->checkout}/program && echo '* filter=x diff=x' > .git/info/attributes",
        ]))->throw();

        $payload = json_encode(['hook_event_name' => 'UserPromptSubmit', 'prompt' => 'Go on', 'cwd' => $copy]);

        $this->relay(['exitCode' => 0], 'UserPromptSubmit', $payload, $received);

        $this->assertSame(['door.txt'], File::json($received)['journal_lag']['files']);
        $this->assertFileDoesNotExist($ran);

        Process::path($copy)->run('git diff')->throw();

        $this->assertFileExists($ran, 'The programs of the trial start with an ordinary Git.');
    }

    public function test_the_manifests_of_the_project_are_sent_when_a_session_starts_and_at_no_other_moment(): void
    {
        $received = "{$this->checkout}/received.json";
        $folder = "{$this->checkout}/web";

        File::ensureDirectoryExists($folder);
        File::put("{$this->checkout}/Makefile", "seed:\n\t./seed\n");
        File::put("{$this->checkout}/package.json", '{"name": "top"}');
        File::put("{$folder}/package.json", '{"name": "web"}');
        File::put("{$folder}/composer.json", str_repeat(' ', 70000));

        Process::path($this->checkout)->run('git init -q .')->throw();

        $payload = ['hook_event_name' => 'SessionStart', 'cwd' => $folder];

        $this->relay(['exitCode' => 0], 'SessionStart', json_encode($payload), $received);

        $this->assertSame([
            'package.json' => '{"name": "web"}',
            'Makefile' => "seed:\n\t./seed\n",
        ], File::json($received)['journal_manifests']);

        $this->relay(['exitCode' => 0], 'SessionStart', json_encode([...$payload, 'agent_id' => 'child']), $received);

        $this->assertArrayNotHasKey('journal_manifests', File::json($received));

        $request = json_encode([...$payload, 'hook_event_name' => 'PreToolUse']);
        $this->relay(['exitCode' => 0], 'PreToolUse', $request, $received);

        $this->assertArrayNotHasKey('journal_manifests', File::json($received));
    }

    /**
     * The tokens the hook reports for the transcript; none when it found none.
     *
     * @param  string  $transcript
     * @return Option<int>
     */
    private function tokensIn(string $transcript): Option
    {
        return Option::fromArraysValue($this->receivedWith($transcript), 'journal_context_tokens');
    }

    /**
     * What the journal receives of a hook of an agent with the transcript.
     *
     * @param  string  $transcript
     * @return array<string, mixed>
     */
    private function receivedWith(string $transcript): array
    {
        $folder = sys_get_temp_dir().'/journal-transcript-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        File::put("{$folder}/transcript.jsonl", $transcript);

        $this->relay(
            ['exitCode' => 0],
            'Stop',
            json_encode(['transcript_path' => "{$folder}/transcript.jsonl"], JSON_THROW_ON_ERROR),
            "{$folder}/received.json",
        );

        $received = File::json("{$folder}/received.json");

        File::deleteDirectory($folder);

        return $received;
    }

    #[TestWith(['PreToolUse'])]
    #[TestWith(['PostToolUse'])]
    public function test_the_answer_around_a_shell_command_closes_its_output_while_files_are_still_looked_at(string $moment): void
    {
        File::copyDirectory(resource_path('terminal/lib'), "{$this->checkout}/lib");
        File::put("{$this->checkout}/journal-file-scan.sh", "sleep 1\n: > \"{$this->checkout}/looked\"\n");
        File::ensureDirectoryExists("{$this->checkout}/file-scan");
        File::put("{$this->checkout}/file-scan/call-.main.toolu_1", '{}');
        File::put("{$this->checkout}/router.php", self::ROUTER);
        File::put("{$this->checkout}/payload", json_encode(['tool_name' => 'Bash', 'tool_use_id' => 'toolu_1'], JSON_THROW_ON_ERROR));

        $reply = json_encode(['stdout' => 'A message.', 'exitCode' => 0], JSON_THROW_ON_ERROR);
        $journal = MockServer::start("{$this->checkout}/router.php", ['REPLY' => $reply]);

        File::put("{$this->checkout}/origin", $journal->address()."\n");

        // A driver reads until the output closes, as cat does. The sh of a Mac is bash, which keeps it open where others do not.
        $read = 'bash --posix "$HOOK" claude "$MOMENT" < "$FOLDER/payload" | cat; [ ! -e "$FOLDER/looked" ] || echo " Too late."';

        $result = Process::env([
            'HOOK' => base_path('app/Drivers/resources/journal-hook.sh'),
            'MOMENT' => $moment,
            'FOLDER' => $this->checkout,
            'JOURNAL_PROJECT_ROOT' => $this->checkout,
            'JOURNAL_ORIGIN_FILE' => "{$this->checkout}/origin",
            'JOURNAL_TOKEN' => 'token',
            'JOURNAL_BUNDLE' => $this->checkout,
            'JOURNAL_SERVER_FOLDER' => $this->checkout,
        ])->run(['sh', '-c', $read]);

        $journal->stop();

        $this->assertSame('A message.', $result->output());
    }

    public function test_a_command_the_journal_refuses_keeps_no_state_of_the_files(): void
    {
        File::copyDirectory(resource_path('terminal/lib'), "{$this->checkout}/lib");

        File::put("{$this->checkout}/journal-file-scan.sh", ": > \"{$this->checkout}/looks\"\n");
        File::put("{$this->checkout}/router.php", self::ROUTER);
        File::put("{$this->checkout}/payload", json_encode(['tool_name' => 'Bash', 'tool_use_id' => 'toolu_1'], JSON_THROW_ON_ERROR));

        $reply = json_encode(['stderr' => 'Not now.', 'exitCode' => 2], JSON_THROW_ON_ERROR);
        $journal = MockServer::start("{$this->checkout}/router.php", ['REPLY' => $reply]);

        File::put("{$this->checkout}/origin", $journal->address()."\n");

        $result = Process::timeout(4)->env([
            'HOOK' => base_path('app/Drivers/resources/journal-hook.sh'),
            'FOLDER' => $this->checkout,
            'JOURNAL_PROJECT_ROOT' => $this->checkout,
            'JOURNAL_ORIGIN_FILE' => "{$this->checkout}/origin",
            'JOURNAL_TOKEN' => 'token',
            'JOURNAL_BUNDLE' => $this->checkout,
            'JOURNAL_SERVER_FOLDER' => $this->checkout,
        ])->run(['sh', '-c', 'sh "$HOOK" claude PreToolUse < "$FOLDER/payload"']);

        $journal->stop();

        $this->assertSame(2, $result->exitCode());
        $this->assertSame('Not now.', $result->errorOutput());
        $this->assertFileDoesNotExist("{$this->checkout}/looks");
        $this->assertDirectoryDoesNotExist("{$this->checkout}/file-scan");
    }

    public function test_after_an_edit_in_a_terminal_the_scan_hears_which_files_the_driver_reported(): void
    {
        $payload = json_encode([
            'session_id' => 'session-1',
            'tool_name' => 'Edit',
            'tool_use_id' => 'toolu_1',
            'tool_input' => ['file_path' => "{$this->checkout}/notes.md"],
        ], JSON_THROW_ON_ERROR);

        posix_mkfifo("{$this->checkout}/steps", 0600);

        File::copyDirectory(resource_path('terminal/lib'), "{$this->checkout}/lib");
        File::put("{$this->checkout}/journal-file-scan.sh", "echo \"$*\" > \"{$this->checkout}/steps\"\n");
        File::put("{$this->checkout}/router.php", self::ROUTER);
        File::put("{$this->checkout}/payload", $payload);

        // A command of another agent that runs meanwhile.
        File::ensureDirectoryExists("{$this->checkout}/file-scan");
        File::put("{$this->checkout}/file-scan/call-session-2.main.toolu_9", '{}');

        $reply = json_encode(['exitCode' => 0], JSON_THROW_ON_ERROR);
        $journal = MockServer::start("{$this->checkout}/router.php", ['REPLY' => $reply]);

        File::put("{$this->checkout}/origin", $journal->address()."\n");

        $result = Process::env([
            'HOOK' => base_path('app/Drivers/resources/journal-hook.sh'),
            'FOLDER' => $this->checkout,
            'JOURNAL_PROJECT_ROOT' => $this->checkout,
            'JOURNAL_ORIGIN_FILE' => "{$this->checkout}/origin",
            'JOURNAL_TOKEN' => 'token',
            'JOURNAL_BUNDLE' => $this->checkout,
            'JOURNAL_SERVER_FOLDER' => $this->checkout,
        ])->run(['sh', '-c', 'sh "$HOOK" claude PostToolUse < "$FOLDER/payload"; cat "$FOLDER/steps"']);

        $journal->stop();

        $this->assertSame("edited session-1.main.toolu_1\n", $result->output());
        $this->assertJsonStringEqualsJsonFile("{$this->checkout}/file-scan/edit-session-1.main.toolu_1", $payload);
    }

    public function test_a_command_in_a_copy_of_the_agent_alone_has_one_look_at_the_files_after_it(): void
    {
        $copy = "{$this->checkout}/.local/share/journal/worktrees/ada/shop";

        $payload = json_encode([
            'session_id' => 'session-1',
            'cwd' => $copy,
            'tool_name' => 'Bash',
            'tool_use_id' => 'toolu_1',
            'tool_input' => ['command' => 'make'],
        ], JSON_THROW_ON_ERROR);

        posix_mkfifo("{$this->checkout}/steps", 0600);

        File::ensureDirectoryExists($copy);
        File::copyDirectory(resource_path('terminal/lib'), "{$this->checkout}/lib");
        File::put("{$this->checkout}/journal-file-scan.sh", "echo \"$*\" > \"{$this->checkout}/steps\"\n");
        File::put("{$this->checkout}/router.php", self::ROUTER);
        File::put("{$this->checkout}/payload", $payload);

        $journal = MockServer::start(
            "{$this->checkout}/router.php",
            ['REPLY' => json_encode(['exitCode' => 0], JSON_THROW_ON_ERROR)],
        );

        File::put("{$this->checkout}/origin", $journal->address()."\n");

        $run = 'for moment in PreToolUse PostToolUse; do sh "$HOOK" claude "$moment" < "$FOLDER/payload"; done; '
            .'cat "$FOLDER/steps"';

        $result = Process::env([
            'HOME' => $this->checkout,
            'HOOK' => base_path('app/Drivers/resources/journal-hook.sh'),
            'FOLDER' => $this->checkout,
            'JOURNAL_PROJECT_ROOT' => $copy,
            'JOURNAL_ORIGIN_FILE' => "{$this->checkout}/origin",
            'JOURNAL_TOKEN' => 'token',
            'JOURNAL_BUNDLE' => $this->checkout,
            'JOURNAL_SERVER_FOLDER' => $this->checkout,
        ])->run(['sh', '-c', $run]);

        $journal->stop();

        $this->assertSame("after copy-session-1.main.toolu_1 {$copy}\n", $result->output());
    }

    public function test_an_edit_while_a_command_runs_in_the_copy_of_another_agent_needs_no_scan(): void
    {
        $payload = json_encode([
            'session_id' => 'session-1',
            'tool_name' => 'Edit',
            'tool_use_id' => 'toolu_1',
            'tool_input' => ['file_path' => "{$this->checkout}/notes.md"],
        ], JSON_THROW_ON_ERROR);

        File::ensureDirectoryExists("{$this->checkout}/file-scan");
        File::put("{$this->checkout}/file-scan/call-copy-session-2.main.toolu_9", '{}');

        $this->relay(['exitCode' => 0], 'PostToolUse', $payload, checkout: $this->checkout, environment: [
            'JOURNAL_SERVER_FOLDER' => $this->checkout,
        ]);

        $this->assertFileDoesNotExist("{$this->checkout}/file-scan/edit-session-1.main.toolu_1");
    }

    public function test_an_edit_while_no_command_runs_needs_no_scan(): void
    {
        $payload = json_encode([
            'session_id' => 'session-1',
            'tool_name' => 'Edit',
            'tool_use_id' => 'toolu_1',
            'tool_input' => ['file_path' => "{$this->checkout}/notes.md"],
        ], JSON_THROW_ON_ERROR);

        $this->relay(['exitCode' => 0], 'PostToolUse', $payload, checkout: $this->checkout, environment: [
            'JOURNAL_SERVER_FOLDER' => $this->checkout,
        ]);

        $this->assertFileDoesNotExist("{$this->checkout}/file-scan/edit-session-1.main.toolu_1");
    }

    public function test_only_the_calls_of_the_agent_itself_that_never_ended_go_with_its_turn(): void
    {
        $payload = json_encode(['session_id' => 'session-1', 'prompt' => 'Go on.'], JSON_THROW_ON_ERROR);

        File::copyDirectory(resource_path('terminal/lib'), "{$this->checkout}/lib");
        File::put("{$this->checkout}/journal-file-scan.sh", '');
        File::put("{$this->checkout}/router.php", self::ROUTER);
        File::put("{$this->checkout}/payload", $payload);
        File::ensureDirectoryExists("{$this->checkout}/file-scan");

        foreach (['call-session-1.main.a', 'call-session-1.main.b', 'ended-session-1.main.b'] as $mark) {
            File::put("{$this->checkout}/file-scan/{$mark}", '{}');
        }

        File::put("{$this->checkout}/file-scan/call-session-1.helper.c", '{}');
        File::put("{$this->checkout}/file-scan/call-session-2.main.d", '{}');

        $reply = json_encode(['exitCode' => 0], JSON_THROW_ON_ERROR);
        $journal = MockServer::start("{$this->checkout}/router.php", ['REPLY' => $reply]);

        File::put("{$this->checkout}/origin", $journal->address()."\n");

        Process::env([
            'HOOK' => base_path('app/Drivers/resources/journal-hook.sh'),
            'FOLDER' => $this->checkout,
            'JOURNAL_PROJECT_ROOT' => $this->checkout,
            'JOURNAL_ORIGIN_FILE' => "{$this->checkout}/origin",
            'JOURNAL_TOKEN' => 'token',
            'JOURNAL_BUNDLE' => $this->checkout,
            'JOURNAL_SERVER_FOLDER' => $this->checkout,
        ])->run(['sh', '-c', 'sh "$HOOK" claude UserPromptSubmit < "$FOLDER/payload"'])->throw();

        $journal->stop();

        $this->assertSame(
            ['call-session-1.helper.c', 'call-session-1.main.b', 'call-session-2.main.d'],
            array_map(basename(...), File::glob("{$this->checkout}/file-scan/call-*")),
        );
    }

    /**
     * Shell lines, with the files they change in a repository that holds notes.md and move.sh.
     *
     * @return array<string, array{string, list<string>}>
     */
    public static function linesInARepository(): array
    {
        return [
            'a reading line' => ['cat notes.md | grep one; git status --short', []],
            'a redirect' => ['cat notes.md > copy.md', ['copy.md']],
            'tee behind a reader' => ['cat notes.md | tee copy.md', ['copy.md']],
            'sed in place' => ["sed -i.log 's/one/three/' notes.md", ['notes.md']],
            'sed that writes' => ["sed -n 'w copy.md' notes.md", ['copy.md']],
            'a script' => ['sh move.sh', ['copy.md', 'notes.md']],
            'a subshell' => ['(ls; echo two >> notes.md)', ['notes.md']],
            'a substitution' => ['echo "$(touch copy.md)"', ['copy.md']],
        ];
    }

    /**
     * The line goes through the whole way: the journal's answer, the hook before it, the line itself, the hook after it.
     *
     * @param  string  $line
     * @param  list<string>  $changed
     */
    #[DataProvider('linesInARepository')]
    public function test_only_a_line_proven_to_read_leaves_no_call_and_every_other_one_reports_its_files(string $line, array $changed): void
    {
        $project = "{$this->checkout}/project";

        File::ensureDirectoryExists($project);
        File::put("{$project}/notes.md", "one\n");
        File::put("{$project}/move.sh", "mv notes.md copy.md\n");
        File::put("{$project}/.gitignore", "*.log\n");
        File::copyDirectory(resource_path('terminal/lib'), "{$this->checkout}/lib");
        File::copy(base_path('app/Drivers/resources/journal-file-scan.sh'), "{$this->checkout}/journal-file-scan.sh");
        File::put("{$this->checkout}/router.php", self::ROUTER);
        File::put("{$this->checkout}/payload", json_encode([
            'tool_name' => 'Bash',
            'tool_use_id' => 'toolu_1',
            'cwd' => $project,
            'tool_input' => ['command' => $line],
        ], JSON_THROW_ON_ERROR));

        posix_mkfifo("{$this->checkout}/changes", 0600);

        $read = $this->app->make(ShellLineReader::class)->read($line);
        $isReading = $read->isReadOnly;
        $journal = MockServer::start("{$this->checkout}/router.php", [
            'REPLY' => json_encode(['exitCode' => 0, ...($isReading ? ['isReadOnly' => true] : [])], JSON_THROW_ON_ERROR),
            'CHANGES' => "{$this->checkout}/changes",
        ]);

        File::put("{$this->checkout}/origin", $journal->address()."\n");

        $in = Process::path($project)->env([
            'HOOK' => base_path('app/Drivers/resources/journal-hook.sh'),
            'PAYLOAD' => "{$this->checkout}/payload",
            'JOURNAL_PROJECT_ROOT' => $project,
            'JOURNAL_ORIGIN_FILE' => "{$this->checkout}/origin",
            'JOURNAL_TOKEN' => 'token',
            'JOURNAL_BUNDLE' => $this->checkout,
            'JOURNAL_SERVER_FOLDER' => $this->checkout,
        ]);

        $commit = 'git init -q . && git add -A && git -c user.name=Test -c user.email=test@journal.test commit -qm first';

        $in->run(['bash', '-c', $commit])->throw();
        $in->run(['bash', '-c', 'sh "$JOURNAL_BUNDLE/journal-file-scan.sh" renew "$JOURNAL_PROJECT_ROOT"'])->throw();
        $in->run(['bash', '-c', 'sh "$HOOK" claude PreToolUse < "$PAYLOAD"'])->throw();

        $keptCalls = File::glob("{$this->checkout}/file-scan/call-*");

        $in->run(['bash', '-c', $line])->throw();
        $in->run(['bash', '-c', 'sh "$HOOK" claude PostToolUse < "$PAYLOAD"'])->throw();

        $reported = $changed === []
            ? []
            : json_decode((string) file_get_contents("{$this->checkout}/changes"), true, flags: JSON_THROW_ON_ERROR)['files'];

        $journal->stop();

        $this->assertSame($changed, array_column($reported, 'path'));
        $this->assertCount($changed === [] ? 0 : 1, $keptCalls);
    }

    /**
     * Runs the hook against a journal that answers with the reply.
     *
     * @param  array<string, mixed>  $reply
     * @param  string  $hookType
     * @param  string  $payload  the hook's JSON
     * @param  string|null  $received  the file the journal writes what it was sent to
     * @param  string|null  $checkout  the folder kept between the calls of an agent that works on the journal itself
     * @param  array<string, string>  $environment  what the agent's surroundings hold besides
     * @param  int|null  $startStatus  the status of the first answer, while the journal is still starting
     * @return ProcessResult
     */
    private function relay(array $reply, string $hookType, string $payload = '{}', string|null $received = null, string|null $checkout = null, array $environment = [], int|null $startStatus = null): ProcessResult
    {
        $folder = $checkout ?? sys_get_temp_dir().'/journal-hook-'.Str::random(8);
        $router = "{$folder}/router.php";

        File::ensureDirectoryExists($folder);

        File::put($router, self::ROUTER);

        $serverEnvironment = array_filter([
            'REPLY' => json_encode($reply, JSON_THROW_ON_ERROR),
            'RECEIVED' => $received,
            'STARTS' => $startStatus === null ? null : "{$folder}/started",
            'START_STATUS' => $startStatus,
        ]);

        $journal = MockServer::start($router, $serverEnvironment);

        File::put("{$folder}/origin", $journal->address()."\n");

        $result = Process::env([
            'JOURNAL_PROJECT_ROOT' => $checkout === null ? $folder : base_path(),
            'JOURNAL_BUNDLE' => resource_path('terminal'),
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => 'token',
            ...$environment,
            'JOURNAL_CONTEXT_USAGE_READER' => base_path('app/Drivers/Claude/resources/context-usage.jq'),
        ])
            ->input($payload)
            ->run(['sh', base_path('app/Drivers/resources/journal-hook.sh'), 'claude', $hookType]);

        $journal->stop();

        if ($checkout === null) {
            File::deleteDirectory($folder);
        }

        return $result;
    }

    /**
     * Runs the hook before a tool while no journal answers at its address.
     *
     * @param  string  $payload
     * @param  array<string, string>  $environment  how long it may try
     */
    private function callWithoutJournal(string $payload, array $environment = ['JOURNAL_START_SECONDS' => '0']): ProcessResult
    {
        return $this->callAt('http://127.0.0.1:9', $payload, $environment);
    }

    /**
     * Runs the hook before a tool with a journal at the address.
     *
     * @param  string  $address
     * @param  string  $payload
     * @param  array<string, string>  $environment  how long it may try
     */
    private function callAt(string $address, string $payload, array $environment): ProcessResult
    {
        $origin = tempnam(sys_get_temp_dir(), 'origin');

        File::put($origin, "{$address}\n");

        $result = Process::env([
            'JOURNAL_ORIGIN_FILE' => $origin,
            'JOURNAL_BUNDLE' => resource_path('terminal'),
            ...$environment,
        ])
            ->input($payload)
            ->run(['sh', base_path('app/Drivers/resources/journal-hook.sh'), 'claude', 'PreToolUse']);

        File::delete($origin);

        return $result;
    }
}
