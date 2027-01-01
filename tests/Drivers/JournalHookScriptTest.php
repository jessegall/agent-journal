<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Options\Option;
use App\Engine\Triggers\ReadingJournalTools;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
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
            echo json_decode((string) getenv('REPLY'), true)['refusal'] ?? '';

            return;
        }

        if (getenv('RECEIVED') !== false) {
            file_put_contents(getenv('RECEIVED'), file_get_contents('php://input'));

            if ($_SERVER['REQUEST_URI'] === '/run-texts') {
                file_put_contents(getenv('RECEIVED').'.texts', file_get_contents('php://input')."\n", FILE_APPEND);
            }
        }

        $lines = getenv('FILE_LINES');

        if (($_SERVER['HTTP_JOURNAL_HOOK_FILES'] ?? '') === 'lines' && $lines !== false) {
            header('Content-Type: text/plain');
            echo $lines;

            return;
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
     * The jq of Debian 12 and Ubuntu 22.04, which the development image holds beside its own newer one.
     */
    private const string OLDEST_JQ = '/opt/jq-1.6/jq';

    /**
     * A jq that writes the facts of a hook as a quoted text, which the shell takes for the name of a command.
     */
    private const string JQ_THAT_QUOTES = <<<'SH'
        #!/bin/sh
        cat
        printf '"HOOK_MOMENT=PreToolUse\\nHOOK_AGENT="' >&2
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

    #[TestWith(['codex'])]
    #[TestWith(['claude'])]
    public function test_a_script_that_falls_over_before_a_tool_holds_it_but_none_that_is_always_free(string $provider): void
    {
        File::ensureDirectoryExists("{$this->checkout}/bin");
        File::put("{$this->checkout}/bin/jq", self::JQ_THAT_QUOTES);
        File::chmod("{$this->checkout}/bin/jq", 0755);

        $relay = fn (string $payload): ProcessResult => $this->relay(
            ['exitCode' => 0],
            'PreToolUse',
            $payload,
            environment: ['PATH' => "{$this->checkout}/bin:".getenv('PATH')],
            provider: $provider,
        );

        $shell = $relay(self::shellCall('ls'));
        $tool = $relay(json_encode(['tool_name' => 'mcp__journal__tasks_update'], JSON_THROW_ON_ERROR));
        $reading = $relay(json_encode(['tool_name' => 'mcp__journal__tasks_index'], JSON_THROW_ON_ERROR));

        $codes = [$shell->exitCode(), $tool->exitCode(), $reading->exitCode()];

        $this->assertSame([2, 2, 1], $codes, $shell->errorOutput());
        $this->assertStringContainsString('journal-hook:', $shell->errorOutput());
    }

    #[TestWith(['codex', ''], 'Codex, newer jq')]
    #[TestWith(['claude', ''], 'Claude, newer jq')]
    #[TestWith(['codex', self::OLDEST_JQ], 'Codex, jq 1.6')]
    #[TestWith(['claude', self::OLDEST_JQ], 'Claude, jq 1.6')]
    public function test_the_recorded_hooks_of_each_driver_are_relayed_with_each_jq(string $provider, string $jq): void
    {
        $environment = $this->useJq($jq);
        $received = "{$this->checkout}/received.json";
        $hooks = self::recordedHooks($provider);

        $this->assertArrayHasKey('PreToolUse', $hooks);

        foreach ($hooks as $moment => $hook) {
            $code = $moment === 'PreToolUse' ? 2 : 0;

            $reply = [
                'stderr' => self::REASON,
                'exitCode' => $code,
            ];

            $payload = json_encode($hook, JSON_THROW_ON_ERROR);

            File::delete($received);

            $result = $this->relay($reply, $moment, $payload, $received, environment: $environment, provider: $provider);

            $this->assertSame([$code, self::REASON], [$result->exitCode(), $result->errorOutput()], $moment);
            $this->assertSame($hook['session_id'], File::json($received)['session_id'], $moment);
        }
    }

    #[TestWith([''], 'newer jq')]
    #[TestWith([self::OLDEST_JQ], 'jq 1.6')]
    public function test_what_claude_writes_only_in_its_transcript_is_read_with_each_jq(string $jq): void
    {
        $notice = "<task-notification>\n<tool-use-id>toolu_1</tool-use-id>\n<status>completed</status>\n"
            ."<summary>ended</summary>\n</task-notification>";

        $lines = [
            [
                'type' => 'assistant',
                'message' => ['usage' => ['input_tokens' => 700]],
            ],
            [
                'type' => 'attachment',
                'attachment' => [
                    'type' => 'queued_command',
                    'prompt' => $notice,
                ],
            ],
            [
                'type' => 'user',
                'message' => ['content' => [
                    [
                        'type' => 'tool_result',
                        'tool_use_id' => 'toolu_2',
                        'is_error' => true,
                        'content' => 'The user said no.',
                    ],
                ]],
            ],
        ];

        $environment = $this->useJq($jq);
        $received = "{$this->checkout}/received.json";
        $transcript = "{$this->checkout}/transcript.jsonl";

        File::put($transcript, implode("\n", array_map(json_encode(...), $lines))."\n");

        $payload = json_encode([
            'hook_event_name' => 'PostToolUse',
            'transcript_path' => $transcript,
        ], JSON_THROW_ON_ERROR);

        $this->relay(['exitCode' => 0], 'PostToolUse', $payload, $received, environment: $environment)->throw();

        $sent = File::json($received);

        $this->assertSame(700, $sent['journal_context_tokens']);
        $this->assertSame(['toolu_2'], $sent['journal_refused_calls']);
        $this->assertCount(1, $sent['journal_background_ends']);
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

    #[TestWith(['codex', 'PreToolUse'])]
    #[TestWith(['claude', 'PreToolUse'])]
    #[TestWith(['codex', 'PostToolUse'])]
    #[TestWith(['claude', 'PostToolUse'])]
    public function test_a_regular_tool_hook_starts_at_most_six_helper_programs(string $provider, string $event): void
    {
        $folder = $this->checkout;
        $transcript = "{$folder}/agent's transcript.jsonl";
        $received = "{$folder}/received.json";
        $environment = $this->countHelperPrograms();

        File::put($transcript, "{\"tool_use_id\":\"toolu_1\"}\n");

        $payload = self::shellCall('git status', [
            'hook_event_name' => $event,
            'tool_use_id' => 'toolu_1',
            'transcript_path' => $transcript,
        ]);

        $result = $this->relay(['exitCode' => 0], $event, $payload, $received, environment: $environment, provider: $provider);
        $programs = File::lines("{$folder}/started")->filter()->all();

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
        $this->assertSame($transcript, File::json($received)['transcript_path']);
        $this->assertLessThanOrEqual(6, count($programs), implode(', ', $programs));
    }

    /**
     * The programs are those of the machine of the user, where many agents work at once. A number here only goes down.
     */
    #[TestWith(['codex', 'PreToolUse', 2])]
    #[TestWith(['claude', 'PreToolUse', 2])]
    #[TestWith(['codex', 'PostToolUse', 3])]
    #[TestWith(['claude', 'PostToolUse', 3])]
    #[TestWith(['codex', 'UserPromptSubmit', 4])]
    #[TestWith(['claude', 'UserPromptSubmit', 4])]
    #[TestWith(['codex', 'Stop', 3])]
    #[TestWith(['claude', 'Stop', 3])]
    #[TestWith(['claude', 'MessageDisplay', 2])]
    public function test_a_hook_starts_no_more_programs_than_its_moment_needs(
        string $provider,
        string $moment,
        int $most,
    ): void {
        $folder = $this->checkout;
        $transcript = "{$folder}/session.jsonl";
        $received = "{$folder}/received.json";
        $environment = [...$this->countHelperPrograms(), ...$this->lookFolders()];

        File::ensureDirectoryExists("{$folder}/.git");
        File::put("{$folder}/.git/HEAD", "ref: refs/heads/local/lamps\n");
        File::put($transcript, self::refusedCall('toolu_1'));

        $send = fn (string $event, array $reply): ProcessResult => $this->relay($reply, $event, self::shellCall('ls', [
            'hook_event_name' => $event,
            'transcript_path' => $transcript,
            'cwd' => $folder,
        ]), $received, environment: $environment, provider: $provider);

        $send('SessionStart', ['exitCode' => 0])->throw();

        File::append($transcript, self::refusedCall('toolu_2'));
        File::delete("{$folder}/started");

        $words = "Say \"why\".\n\tThen go on: C:\\lamps";

        $result = $send($moment, [
            'stdout' => $words,
            'exitCode' => 0,
        ]);

        $programs = File::lines("{$folder}/started")->filter()->all();

        $this->assertSame([0, ''], [$result->exitCode(), $result->errorOutput()]);
        $this->assertSame($moment === 'MessageDisplay' ? '' : $words, $result->output());
        $this->assertLessThanOrEqual($most, count($programs), implode(', ', $programs));
    }

    #[TestWith(['Stop', 0])]
    #[TestWith(['PreToolUse', 2])]
    #[TestWith(['PostToolUse', 0])]
    public function test_a_hook_without_input_is_not_sent_and_holds_a_tool(string $moment, int $exitCode): void
    {
        $received = "{$this->checkout}/received.json";

        File::ensureDirectoryExists($this->checkout);

        $result = $this->relay(['exitCode' => 0], $moment, '', $received);

        $this->assertSame([$exitCode, ''], [$result->exitCode(), $result->output()]);
        $this->assertFileDoesNotExist($received);
    }

    public function test_a_second_reading_that_fails_leaves_what_the_first_one_found(): void
    {
        $folder = $this->checkout;
        $received = "{$folder}/received.json";

        File::ensureDirectoryExists("{$folder}/bin");
        File::put("{$folder}/session.jsonl", self::refusedCall('toolu_1'));

        // The second one gets nothing to read, as with a full disk.
        File::put("{$folder}/bin/jq", <<<SH
            #!/bin/sh
            PATH=\${PATH#*:}
            [ -e '{$folder}/first' ] && exec jq "\$@" < /dev/null
            : > '{$folder}/first'
            exec jq "\$@"
            SH);

        File::chmod("{$folder}/bin/jq", 0755);

        $payload = self::shellCall('ls', [
            'hook_event_name' => 'Stop',
            'transcript_path' => "{$folder}/session.jsonl",
        ]);

        $this->relay(['exitCode' => 0], 'Stop', $payload, $received, environment: [
            ...$this->lookFolders(),
            'PATH' => "{$folder}/bin:".getenv('PATH'),
        ])->throw();

        $this->assertSame('Stop', File::json($received)['hook_event_name']);
    }

    public function test_the_output_of_a_background_command_arrives_as_it_was_whatever_signs_it_holds(): void
    {
        $tasks = "{$this->checkout}/claude-501/session/tasks";
        $received = "{$this->checkout}/received.json";
        $printed = "say \"why\" \\ and \\n } {\"a\": \"}\\\"}\"} \$(id) `x` 'q' %s\tend\n";

        File::ensureDirectoryExists($tasks);
        File::put("{$tasks}/b1.output", $printed);
        File::put("{$tasks}/b2.output", "}\\\n");

        $notice = static fn (string $call, string $file): string => "<task-notification>\n"
            ."<tool-use-id>{$call}</tool-use-id>\n<output-file>{$tasks}/{$file}</output-file>\n"
            ."<status>completed</status>\n<summary>ended</summary>\n</task-notification>";

        $payload = json_encode([
            'hook_event_name' => 'UserPromptSubmit',
            'prompt' => $notice('toolu_1', 'b1.output').$notice('toolu_2', 'b2.output'),
        ], JSON_THROW_ON_ERROR);

        $folders = $this->lookFolders();

        $this->relay(['exitCode' => 0], 'UserPromptSubmit', $payload, $received, environment: $folders)->throw();

        $sent = json_decode(File::get($received), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame([
            'toolu_1' => $printed,
            'toolu_2' => "}\\\n",
        ], $sent['journal_background_outputs']);
    }

    /**
     * The journal refuses the first call, as when a fact that was added is wrong.
     */
    #[TestWith([400])]
    #[TestWith([500])]
    public function test_a_hook_that_is_refused_with_its_facts_goes_once_more_as_the_driver_gave_it(int $status): void
    {
        $folder = $this->checkout;
        $received = "{$folder}/received.json";

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/session.jsonl", self::refusedCall('toolu_1'));

        $payload = self::shellCall('ls', [
            'hook_event_name' => 'PostToolUse',
            'transcript_path' => "{$folder}/session.jsonl",
        ]);

        $reply = [
            'stdout' => 'Go on.',
            'exitCode' => 0,
        ];

        $folders = $this->lookFolders();
        $result = $this->relay($reply, 'PostToolUse', $payload, $received, environment: $folders, startStatus: $status);

        $this->assertSame([0, 'Go on.'], [$result->exitCode(), $result->output()], $result->errorOutput());
        $this->assertSame(json_decode($payload, true), File::json($received));

        $this->relay(['exitCode' => 0], 'PostToolUse', $payload, $received, environment: $folders)->throw();

        $this->assertSame(['toolu_1'], File::json($received)['journal_refused_calls']);
    }

    public function test_facts_the_journal_refuses_twice_are_left_out_and_noted_and_new_ones_still_go(): void
    {
        $folder = $this->checkout;
        $transcript = "{$folder}/session.jsonl";

        File::ensureDirectoryExists($folder);
        File::put($transcript, self::refusedCall('toolu_1'));

        $this->assertSame([], $this->refusedCallsAt('PostToolUse', $transcript, status: 400));

        File::append($transcript, self::refusedCall('toolu_2'));

        $this->assertSame([], $this->refusedCallsAt('PostToolUse', $transcript, status: 400));
        $this->assertStringContainsString('toolu_1', File::get("{$folder}/chat/left-out-facts.log"));
        $this->assertSame(['toolu_2'], $this->refusedCallsAt('PostToolUse', $transcript));
        $this->assertSame([], $this->refusedCallsAt('PostToolUse', $transcript));
    }

    public function test_a_transcript_is_read_after_a_tool_and_only_from_where_the_last_look_ended(): void
    {
        $folder = $this->checkout;
        $transcript = "{$folder}/session.jsonl";

        File::ensureDirectoryExists($folder);
        File::put($transcript, self::refusedCall('toolu_1').self::refusedCall('toolu_2'));

        $refusedAt = $this->refusedCallsAt(...);

        $this->assertSame(['toolu_1', 'toolu_2'], $refusedAt('Stop', $transcript));

        // What was read before is never read again, so a change in it is not seen.
        File::put($transcript, self::refusedCall('toolu_8').self::refusedCall('toolu_2').self::refusedCall('toolu_3'));

        $this->assertSame([], $refusedAt('PreToolUse', $transcript));
        $this->assertSame(['toolu_3'], $refusedAt('PostToolUse', $transcript));

        File::put($transcript, self::refusedCall('toolu_9'));

        $this->assertSame(['toolu_9'], $refusedAt('PostToolUse', $transcript), 'Another file is read anew.');
    }

    public function test_what_a_tool_of_another_agent_left_unread_comes_with_the_next_hook_of_its_own_agent(): void
    {
        $folder = $this->checkout;
        $transcript = "{$folder}/session.jsonl";
        $native = "{$folder}/session/subagents/agent-a1.jsonl";

        File::ensureDirectoryExists(dirname($native));
        File::put($transcript, self::refusedCall('toolu_1'));
        File::put($native, self::refusedCall('native_1'));

        $refusedAt = $this->refusedCallsAt(...);

        $this->assertSame(['toolu_1'], $refusedAt('Stop', $transcript));
        $this->assertSame(['native_1'], $refusedAt('SubagentStart', $transcript, 'a1'));

        File::append($transcript, self::refusedCall('toolu_2'));
        File::append($native, self::refusedCall('native_2'));

        $this->assertSame([], $refusedAt('PostToolUse', $transcript));
        $this->assertSame(['toolu_2'], $refusedAt('PostToolUse', $transcript));
        $this->assertSame(['native_2'], $refusedAt('SubagentStop', $transcript, 'a1'));
    }

    public function test_a_native_agent_is_read_on_from_its_last_look_when_its_session_was_never_read(): void
    {
        $native = "{$this->checkout}/session/subagents/agent-a1.jsonl";

        File::ensureDirectoryExists(dirname($native));
        File::put($native, self::refusedCall('native_1').self::refusedCall('native_2'));

        $refusedAt = fn (): array => $this->refusedCallsAt('PostToolUse', "{$this->checkout}/session.jsonl", 'a1');

        $this->assertSame(['native_1', 'native_2'], $refusedAt());

        File::put($native, self::refusedCall('native_8').self::refusedCall('native_2').self::refusedCall('native_3'));

        $this->assertSame(['native_3'], $refusedAt());
    }

    #[TestWith(['PreToolUse'])]
    #[TestWith(['PostToolUse'])]
    public function test_a_hook_says_how_full_the_context_was_until_it_is_compacted(string $moment): void
    {
        $folder = $this->checkout;
        $transcript = "{$folder}/session.jsonl";
        $received = "{$folder}/received.json";

        $answer = json_encode([
            'type' => 'assistant',
            'message' => [
                'model' => 'claude-opus-5-6',
                'usage' => ['input_tokens' => 700],
            ],
        ], JSON_THROW_ON_ERROR);

        $compacted = json_encode([
            'type' => 'system',
            'subtype' => 'compact_boundary',
        ], JSON_THROW_ON_ERROR);

        File::ensureDirectoryExists($folder);
        File::put($transcript, "{$answer}\n");

        $send = function (string $event) use ($transcript, $received): array {
            $payload = self::shellCall('ls', [
                'hook_event_name' => $event,
                'transcript_path' => $transcript,
            ]);

            $this->relay(['exitCode' => 0], $event, $payload, $received, environment: $this->lookFolders())->throw();

            return File::json($received);
        };

        $send('Stop');

        $known = $send($moment);

        $this->assertSame(700, $known['journal_context_tokens']);
        $this->assertSame('claude-opus-5-6', $known['journal_answering_model']);

        File::append($transcript, "{$compacted}\n");

        $send('SessionStart');

        $this->assertArrayNotHasKey('journal_context_tokens', $send($moment));
    }

    /**
     * The calls the hook says were refused, for an agent whose earlier hooks were sent the same way.
     *
     * @param  string  $moment
     * @param  string  $transcript
     * @param  string  $agentId
     * @param  int|null  $status  the status of the first answer, when the journal refuses it
     * @return list<string>
     */
    private function refusedCallsAt(
        string $moment,
        string $transcript,
        string $agentId = '',
        int|null $status = null,
    ): array {
        $received = "{$this->checkout}/received.json";

        $payload = self::shellCall('ls', array_filter([
            'hook_event_name' => $moment,
            'transcript_path' => $transcript,
            'agent_id' => $agentId,
        ]));

        $folders = $this->lookFolders();

        $reply = ['exitCode' => 0];

        $this->relay($reply, $moment, $payload, $received, environment: $folders, startStatus: $status)->throw();

        return File::json($received)['journal_refused_calls'] ?? [];
    }

    /**
     * The folders of a chat of its own, in which the hook keeps how far it read.
     *
     * @return array<string, string>
     */
    private function lookFolders(): array
    {
        File::ensureDirectoryExists("{$this->checkout}/chat");

        return [
            'CLAUDE_CONFIG_DIR' => "{$this->checkout}/chat",
            'JOURNAL_SESSION_FILE' => "{$this->checkout}/chat/session",
        ];
    }

    /**
     * A line of Claude's transcript that says a call was refused.
     */
    private static function refusedCall(string $callId): string
    {
        $result = [
            'type' => 'tool_result',
            'tool_use_id' => $callId,
            'is_error' => true,
            'content' => 'The user said no.',
        ];

        return json_encode([
            'type' => 'user',
            'message' => ['content' => [$result]],
        ], JSON_THROW_ON_ERROR)."\n";
    }

    public function test_a_silent_claude_edit_in_its_repository_starts_no_extra_program(): void
    {
        $folder = $this->checkout;
        $environment = $this->countHelperPrograms();
        $path = "{$folder}/docs/notes with spaces.md";

        File::ensureDirectoryExists("{$folder}/.git");
        File::ensureDirectoryExists("{$folder}/docs");

        $payload = self::shellCall('echo once > "docs/notes with spaces.md"', [
            'hook_event_name' => 'PreToolUse',
            'tool_use_id' => 'toolu_1',
            'cwd' => $folder,
        ]);

        $this->relay(['exitCode' => 0], 'PreToolUse', $payload, environment: $environment)->throw();

        $baseline = File::lines("{$folder}/started")->all();

        File::delete("{$folder}/started");

        $lines = "journal-hook-files\n{$path}\n";

        $reply = [
            'exitCode' => 0,
            'follows' => [$path],
        ];

        $this->relay($reply, 'PreToolUse', $payload, environment: $environment, fileLines: $lines)->throw();

        $this->assertSame($baseline, File::lines("{$folder}/started")->all());
    }

    #[TestWith(["journal-hook-files\n"])]
    #[TestWith(["journal-hook-files\n/unfinished"])]
    #[TestWith(["journal-hook-files\nrelative/path\n"])]
    public function test_malformed_file_lines_block_the_tool(string $lines): void
    {
        $result = $this->relay(['exitCode' => 2], 'PreToolUse', fileLines: $lines);

        $this->assertSame(2, $result->exitCode());
    }

    /**
     * The environment that records each program the hook starts in the checkout.
     *
     * @return array<string, string>
     */
    private function countHelperPrograms(): array
    {
        $folder = $this->checkout;
        $started = "{$folder}/started";

        File::ensureDirectoryExists("{$folder}/bin");

        $helpers = [
            'cat',
            'comm',
            'cp',
            'curl',
            'date',
            'dirname',
            'git',
            'grep',
            'head',
            'jq',
            'mkdir',
            'mktemp',
            'mv',
            'nohup',
            'rm',
            'sed',
            'sleep',
            'sort',
            'tail',
            'tr',
            'wc',
        ];

        foreach ($helpers as $program) {
            $script = <<<SH
                #!/bin/sh
                printf '%s\\n' '$program' >> '{$started}'
                PATH=\${PATH#*:}
                exec $program "\$@"
                SH;

            File::put("{$folder}/bin/{$program}", $script);

            File::chmod("{$folder}/bin/{$program}", 0755);
        }

        return ['PATH' => "{$folder}/bin:".getenv('PATH')];
    }

    /**
     * What claude -p and codex exec report of their own session when an agent runs them.
     */
    #[TestWith(['Stop'])]
    #[TestWith(['SessionEnd'])]
    #[TestWith(['SessionStart'])]
    #[TestWith(['UserPromptSubmit'])]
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

    #[TestWith(['Interrupt'])]
    #[TestWith(['PermissionRequest'])]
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

    #[TestWith(['claude', 'PreCompact'])]
    #[TestWith(['claude', 'PostCompact'])]
    #[TestWith(['codex', 'PreCompact'])]
    #[TestWith(['codex', 'PostCompact'])]
    public function test_the_hook_of_a_compaction_is_sent_as_it_came_and_prints_nothing(
        string $provider,
        string $moment,
    ): void {
        $received = "{$this->checkout}/received.json";
        $payload = json_encode([
            'hook_event_name' => $moment,
            'trigger' => 'auto',
            'session_id' => 'session_1',
        ], JSON_THROW_ON_ERROR);
        $environment = $this->countHelperPrograms();

        File::put("{$this->checkout}/router.php", self::ROUTER);

        $journal = MockServer::start("{$this->checkout}/router.php", ['RECEIVED' => $received, 'REPLY' => '{}']);
        File::put("{$this->checkout}/origin", $journal->address()."\n");

        $ended = $this->runOverSocket([$provider, $moment], $payload, [
            'JOURNAL_BUNDLE' => resource_path('terminal'),
            'JOURNAL_ORIGIN_FILE' => "{$this->checkout}/origin",
            'JOURNAL_TOKEN' => 'token',
            ...$environment,
        ]);

        // Nobody waits for the send, so the journal gets it after the hook ended.
        $arrived = $this->awaitFile($received);
        $journal->stop();

        $this->assertSame([0, ''], $ended);
        $this->assertTrue($arrived, 'The journal never got the hook.');
        $this->assertSame("{$payload}\n", File::get($received));
        $this->assertSame(['curl'], File::lines("{$this->checkout}/started")->filter()->values()->all());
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
            'message' => ['content' => [[
                'type' => 'thinking',
                'thinking' => "Words of {$id}",
            ]]],
            ...($isKept ? ['staysIfReplyIsCut' => true] : []),
        ], JSON_THROW_ON_ERROR)."\n";

        $sentWords = function (string $hookType, array $more = []) use ($folder, $transcript): array {
            File::delete("{$folder}/received.json.texts");

            $payload = [
                'hook_event_name' => $hookType,
                'transcript_path' => $transcript,
                ...$more,
            ];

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

    #[TestWith([''], 'newer jq')]
    #[TestWith([self::OLDEST_JQ], 'jq 1.6')]
    public function test_jq_reads_only_what_the_journal_gives_it(string $jq): void
    {
        $home = "{$this->checkout}/home";
        $received = "{$this->checkout}/received.json";
        $environment = [...$this->useJq($jq), 'HOME' => $home];

        File::ensureDirectoryExists($home);
        File::put("{$home}/.jq", "def (\n");

        $reply = [
            'stderr' => self::REASON,
            'exitCode' => 2,
        ];

        $result = $this->relay($reply, 'PreToolUse', self::shellCall('rm x'), $received, environment: $environment);

        $this->assertSame([2, self::REASON], [$result->exitCode(), $result->errorOutput()]);
        $this->assertSame('Bash', File::json($received)['tool_name']);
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
                'message' => ['content' => [[
                    'type' => 'thinking',
                    'thinking' => "Words {$number}",
                ]]],
            ];

            $lines[] = [
                'type' => 'attachment',
                'attachment' => [
                    'type' => 'queued_command',
                    'prompt' => $notice,
                ],
            ];

            $lines[] = [
                'type' => 'user',
                'message' => ['content' => [[
                    'type' => 'tool_result',
                    'tool_use_id' => "refused-{$number}",
                    'is_error' => true,
                    'content' => 'The user said no.',
                ]]],
            ];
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

    public function test_a_panic_keeps_the_refusal_of_a_held_agent_and_ends_with_it(): void
    {
        $held = [
            'stderr' => 'No.',
            'exitCode' => 2,
            'held' => true,
        ];
        $start = self::shellCall('journal panic "all is refused"');

        $this->assertSame(2, $this->relayInCheckout('PreToolUse', $start, $held)->exitCode());
        $this->assertSame(2, $this->relayInCheckout('PreToolUse', self::shellCall('ls'))->exitCode());
    }

    public function test_no_panic_starts_while_the_last_answer_refused_a_held_agent(): void
    {
        $held = [
            'stderr' => 'No.',
            'exitCode' => 2,
            'held' => true,
        ];
        $start = self::shellCall('journal panic "all is refused"');

        $this->relayInCheckout('PreToolUse', self::shellCall('ls'), $held);
        $this->assertSame(2, $this->relayInCheckout('PreToolUse', $start)->exitCode());

        $this->relayInCheckout('PreToolUse', self::shellCall('ls'), ['exitCode' => 0]);
        $this->assertSame(0, $this->relayInCheckout('PreToolUse', $start)->exitCode());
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

    #[TestWith(['PostToolUse', 'Read', true])]
    #[TestWith(['UserPromptSubmit', '', false])]
    #[TestWith(['PreToolUse', 'AskUserQuestion', true])]
    #[TestWith(['PostToolUse', 'AskUserQuestion', false])]
    public function test_a_question_the_driver_showed_is_over_once_its_tool_ran_or_a_turn_began(
        string $moment,
        string $tool,
        bool $isOpen,
    ): void {
        $folder = sys_get_temp_dir().'/journal-display-'.Str::random(8);

        $payload = json_encode([
            'hook_event_name' => $moment,
            'tool_name' => $tool,
        ], JSON_THROW_ON_ERROR);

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
        $result = $this->relay([
            'stdout' => 'Go on.',
            'exitCode' => 0,
        ], 'PreToolUse', self::shellCall('ls'), startStatus: $status);

        $this->assertSame([0, 'Go on.'], [$result->exitCode(), $result->output()]);
    }

    public function test_a_refused_hook_names_what_the_journal_refused(): void
    {
        $refusal = ['refusal' => "Ada keeps its settings.\nAnother line"];

        $result = $this->relay($refusal, 'PreToolUse', self::shellCall('ls'), startStatus: 403);

        $this->assertSame(2, $result->exitCode());
        $this->assertStringContainsString('Ada keeps its settings.', $result->errorOutput());
        $this->assertStringNotContainsString('Another line', $result->errorOutput());
    }

    #[TestWith([1])]
    #[TestWith([56])]
    public function test_a_hook_is_sent_again_after_a_connection_that_broke(int $code): void
    {
        $folder = "{$this->checkout}/bin";

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/curl", self::BROKEN_CURL);
        File::chmod("{$folder}/curl", 0755);

        $result = $this->relay([
            'stdout' => 'Go on.',
            'exitCode' => 0,
        ], 'PreToolUse', self::shellCall('ls'), environment: [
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

        $reply = json_encode([
            'stdout' => 'Go on.',
            'exitCode' => 0,
        ], JSON_THROW_ON_ERROR);

        $journal = MockServer::start("{$this->checkout}/router.php", ['REPLY' => $reply]);
        $other = stream_socket_server("tcp://[::1]:{$journal->port}");

        $result = $this->callAt("http://localhost:{$journal->port}", self::shellCall('ls'), [
            'JOURNAL_HOOK_SECONDS' => '1',
        ]);

        $journal->stop();

        $this->assertIsResource($other);
        $this->assertSame([0, 'Go on.'], [$result->exitCode(), $result->output()]);
    }

    public function test_the_tools_that_are_always_free_are_those_of_the_program_for_hooks(): void
    {
        $script = File::get(base_path('app/Drivers/resources/journal-hook.sh'));
        $names = Str::of($script)->after('case "${1#mcp__journal__}" in')->before('*) return 1')->value();

        preg_match_all('/[a-z_]+/', $names, $found);

        $written = ['search', 'messages_create', 'message_reactions_add', 'processes_await'];

        $this->assertEqualsCanonicalizing([...ReadingJournalTools::NAMES, ...$written], $found[0]);
    }

    public function test_a_journal_that_stays_away_holds_a_shell_line_and_its_own_tools_that_change_something(): void
    {
        $shell = $this->callWithoutJournal(self::shellCall('ls'));
        $deletes = $this->callWithoutJournal(self::journalCall('tasks_delete'));
        $starts = $this->callWithoutJournal(self::journalCall('processes_start'));

        $this->assertSame([2, 2, 2], [$shell->exitCode(), $deletes->exitCode(), $starts->exitCode()]);
    }

    #[TestWith(['search'])]
    #[TestWith(['tasks_index'])]
    #[TestWith(['overview_read'])]
    #[TestWith(['messages_read'])]
    #[TestWith(['messages_create'])]
    #[TestWith(['processes_await'])]
    public function test_a_journal_that_stays_away_holds_no_tool_that_reads_searches_writes_or_waits(string $name): void
    {
        $this->assertSame(0, $this->callWithoutJournal(self::journalCall($name))->exitCode());
    }

    public function test_a_hook_gives_up_by_the_clock_however_often_it_may_still_try(): void
    {
        $result = $this->callWithoutJournal(self::shellCall('ls'), [
            'JOURNAL_START_SECONDS' => '40',
            'JOURNAL_HOOK_SECONDS' => '1',
        ]);

        $this->assertSame(2, $result->exitCode());
        $this->assertSame('', $result->output());
    }

    public function test_a_tool_of_the_journal_waits_minutes_for_it_and_a_shell_line_under_one(): void
    {
        [$tool, $toolTries] = $this->callJournalBackAfter(100, self::journalCall('tasks_delete'));
        [$shell, $shellTries] = $this->callJournalBackAfter(100, self::shellCall('ls'));

        $this->assertSame([0, 101], [$tool->exitCode(), $toolTries]);
        $this->assertSame([2, 41], [$shell->exitCode(), $shellTries]);
    }

    public function test_a_journal_that_takes_the_call_and_never_answers_ends_in_a_refusal(): void
    {
        $silent = stream_socket_server('tcp://127.0.0.1:0');
        $address = stream_socket_get_name($silent, remote: false);

        $result = $this->callAt("http://{$address}", self::shellCall('ls'), ['JOURNAL_HOOK_SECONDS' => '1']);

        $this->assertIsResource($silent);
        $this->assertSame([2, ''], [$result->exitCode(), $result->output()]);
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
     * The environment in which the hook runs the jq at the path, or the one of the image for none.
     *
     * @param  string  $jq
     * @return array<string, string>
     */
    private function useJq(string $jq): array
    {
        File::ensureDirectoryExists($this->checkout);

        if ($jq === '') {
            return [];
        }

        $this->assertSame('jq-1.6', trim(Process::run([$jq, '--version'])->output()));

        return ['PATH' => dirname($jq).':'.getenv('PATH')];
    }

    /**
     * The first recorded hook of the driver at each moment its settings send to the journal, by moment.
     *
     * @param  string  $provider
     * @return array<string, array<string, mixed>>
     */
    private static function recordedHooks(string $provider): array
    {
        $hooks = [];

        $moments = [
            'SessionStart',
            'UserPromptSubmit',
            'PreToolUse',
            'PostToolUse',
            'Stop',
            'SubagentStart',
            'SubagentStop',
        ];

        foreach (File::json(base_path("tests/Recordings/Hooks/{$provider}-hooks.json"))['payloads'] as $payload) {
            $moment = $payload['hook_event_name'] ?? '';

            if (in_array($moment, $moments, true)) {
                $hooks[$moment] ??= $payload;
            }
        }

        return $hooks;
    }

    /**
     * A call of one of the journal's own tools.
     */
    private static function journalCall(string $name): string
    {
        return json_encode(['tool_name' => "mcp__journal__{$name}"], JSON_THROW_ON_ERROR);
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

    public function test_the_next_hook_sends_text_written_after_the_tool_was_requested(): void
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

        $late = implode("\n", [
            $line([
                'type' => 'text',
                'text' => 'I look.',
            ]),
            $line([
                'type' => 'tool_use',
                'id' => 'toolu_1',
            ]),
            '',
        ]);

        $received = "{$folder}/received.json";

        $payload = [
            'tool_use_id' => 'toolu_1',
            'transcript_path' => $transcript,
        ];

        $pre = json_encode([
            'hook_event_name' => 'PreToolUse',
            ...$payload,
        ], JSON_THROW_ON_ERROR);

        $this->relay(['exitCode' => 0], 'PreToolUse', $pre, $received);

        $before = File::json($received);

        File::put($transcript, $late);

        $post = json_encode([
            'hook_event_name' => 'PostToolUse',
            ...$payload,
        ], JSON_THROW_ON_ERROR);

        $this->relay(['exitCode' => 0], 'PostToolUse', $post, $received);

        $after = File::json($received);

        File::deleteDirectory($folder);

        $text = [
            'id' => 'line-1',
            'text' => 'I look.',
        ];

        $this->assertArrayNotHasKey('journal_texts', $before);
        $this->assertSame([$text], $after['journal_texts']);
    }

    #[TestWith([[]], 'in a window')]
    #[TestWith([['JOURNAL_HEADLESS' => 'yes']], 'without a window')]
    public function test_a_tool_never_waits_for_the_transcript(array $environment): void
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

        $this->assertFalse($hasRested);
    }

    #[TestWith([null, 'session.jsonl'])]
    #[TestWith(['a1b2', 'session/subagents/agent-a1b2.jsonl'])]
    public function test_the_end_of_a_background_command_in_the_agents_own_transcript_is_sent_along(string|null $agentId, string $file): void
    {
        $folder = sys_get_temp_dir().'/journal-ends-'.Str::random(8);

        $notice = "<task-notification>\n<task-id>b1</task-id>\n<tool-use-id>toolu_1</tool-use-id>\n<status>completed</status>\n"
            .'<summary>Background command "'.str_repeat('x', 500).'" completed (exit code 3)</summary>'."\n</task-notification>";

        $lines = [
            [
                'type' => 'user',
                'message' => ['content' => $notice],
            ],
            [
                'type' => 'attachment',
                'attachment' => [
                    'type' => 'queued_command',
                    'prompt' => $notice,
                ],
            ],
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

        $payload = json_encode([
            'hook_event_name' => 'UserPromptSubmit',
            'prompt' => $prompt,
        ], JSON_THROW_ON_ERROR);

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
                [
                    'type' => 'tool_result',
                    'content' => $content,
                    'is_error' => $isError,
                    'tool_use_id' => $id,
                ],
            ]],
        ];

        $lines = [
            $result('toolu_refused', 'Dangerous rm operation detected in `rm -f $FOLDER/*`.'),
            $result('toolu_denied', [[
                'type' => 'text',
                'text' => 'The user does not want to run this.',
            ]]),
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

        $this->relay(['exitCode' => 0], 'Stop', received: $received, environment: [
            'JOURNAL_CONTEXT_WINDOW' => '400000',
        ]);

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

        $payload = [
            'hook_event_name' => 'PostToolUse',
            'cwd' => $this->checkout,
        ];

        $this->relay(['exitCode' => 0], 'PostToolUse', json_encode($payload), $received);

        $this->assertSame($branch ?? $commit, File::json($received)['journal_branch']);

        $this->relay(['exitCode' => 0], 'PostToolUse', json_encode([
            ...$payload,
            'agent_id' => 'child',
        ]), $received);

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

        $payload = json_encode([
            'hook_event_name' => 'UserPromptSubmit',
            'prompt' => 'Go on',
            'cwd' => $this->checkout,
        ]);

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

        $payload = json_encode([
            'hook_event_name' => 'UserPromptSubmit',
            'prompt' => 'Go on',
            'cwd' => $copy,
        ]);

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

        $payload = [
            'hook_event_name' => 'SessionStart',
            'cwd' => $folder,
        ];

        $this->relay(['exitCode' => 0], 'SessionStart', json_encode($payload), $received);

        $this->assertSame([
            'package.json' => '{"name": "web"}',
            'Makefile' => "seed:\n\t./seed\n",
        ], File::json($received)['journal_manifests']);

        $this->relay(['exitCode' => 0], 'SessionStart', json_encode([
            ...$payload,
            'agent_id' => 'child',
        ]), $received);

        $this->assertArrayNotHasKey('journal_manifests', File::json($received));

        $request = json_encode([
            ...$payload,
            'hook_event_name' => 'PreToolUse',
        ]);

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

    public function test_the_answer_to_a_finished_line_closes_its_output_while_its_files_are_still_reported(): void
    {
        File::ensureDirectoryExists("{$this->checkout}/kept-files/session-1.main.toolu_1");

        File::put("{$this->checkout}/journal-file-report.sh", "sleep 1\n: > \"{$this->checkout}/reported\"\n");

        // A driver reads until the output closes, as cat does. The sh of a Mac is bash, which keeps it open where others do not.
        $read = 'bash --posix "$HOOK" codex PostToolUse < "$FOLDER/payload" | cat; [ ! -e "$FOLDER/reported" ] || echo " Too late."';

        $this->assertSame('A message.', $this->runOnFiles($read, [
            'stdout' => 'A message.',
            'exitCode' => 0,
        ])->output());
    }

    #[TestWith([['exitCode' => 0], 'PreToolUse', 0])]
    #[TestWith([['exitCode' => 0], 'PostToolUse', 0])]
    #[TestWith([
        [
            'stderr' => 'Not now.',
            'exitCode' => 2,
            'follows' => ['notes.md'],
        ],
        'PreToolUse',
        2,
    ])]
    public function test_a_refused_line_and_one_that_names_no_files_keep_nothing_and_report_nothing(array $reply, string $moment, int $exitCode): void
    {
        File::ensureDirectoryExists($this->checkout);

        File::put("{$this->checkout}/journal-file-report.sh", ": > \"{$this->checkout}/reported\"\n");

        $result = $this->runOnFiles("sh \"\$HOOK\" codex {$moment} < \"\$FOLDER/payload\"", $reply);

        $this->assertSame($exitCode, $result->exitCode());
        $this->assertDirectoryDoesNotExist("{$this->checkout}/kept-files");
        $this->assertFileDoesNotExist("{$this->checkout}/reported");
    }

    public function test_the_files_a_line_names_are_kept_before_it_runs_and_reported_once_it_ended(): void
    {
        File::ensureDirectoryExists($this->checkout);

        posix_mkfifo("{$this->checkout}/steps", 0600);

        File::put("{$this->checkout}/notes.md", "one\n");
        File::put("{$this->checkout}/outside.md", "secret\n");

        File::link("{$this->checkout}/outside.md", "{$this->checkout}/link.md");

        File::put("{$this->checkout}/journal-file-report.sh", <<<SH
            cd "\$1" && { echo "\${1##*/} \$2 \$3"; head -n 9 names 1 2 3 2> /dev/null; ls; } > "{$this->checkout}/steps"
            SH);

        $follows = ["{$this->checkout}/notes.md", "{$this->checkout}/new.md", "{$this->checkout}/link.md"];

        $run = 'sh "$HOOK" codex PreToolUse < "$FOLDER/payload"; echo two > "$FOLDER/notes.md"; '
            .'sh "$HOOK" codex PostToolUse < "$FOLDER/payload"; cat "$FOLDER/steps"';

        $printed = $this->runOnFiles($run, [
            'exitCode' => 0,
            'follows' => $follows,
        ])->output();

        $this->assertSame(implode("\n", [
            "ended-session-1.main.toolu_1 toolu_1 {$this->checkout}",
            '==> names <==',
            ...$follows,
            '',
            '==> 1 <==',
            'one',
            '1',
            'names',
            '',
        ]), $printed);
    }

    #[TestWith([1])]
    #[TestWith([2])]
    #[TestWith([3])]
    public function test_the_files_a_line_names_are_kept_with_one_program(int $files): void
    {
        $environment = $this->countHelperPrograms();
        $names = array_slice(['notes.md', 'more.md', 'last.md'], 0, $files);
        $follows = array_map(fn (string $name): string => "{$this->checkout}/{$name}", $names);

        foreach ($follows as $path) {
            File::put($path, basename($path)."\n");
        }

        File::ensureDirectoryExists("{$this->checkout}/kept-files");

        $named = [...$follows, "{$this->checkout}/new.md"];
        $lines = "journal-hook-files\n".implode("\n", $named)."\n";

        $this->runOnFiles('sh "$HOOK" codex PreToolUse < "$FOLDER/payload"', ['exitCode' => 0], $lines, $environment)->throw();

        $programs = File::lines("{$this->checkout}/started")->filter()->all();
        $kept = "{$this->checkout}/kept-files/session-1.main.toolu_1";
        $written = File::lines("{$kept}.names")->filter()->values()->all();

        $this->assertLessThanOrEqual(3, count($programs), implode(', ', $programs));
        $this->assertSame($named, $written);
        $this->assertStringContainsString("notes.md\n", File::get($files === 1 ? "{$kept}.1" : "{$kept}.before"));
    }

    #[TestWith([true], 'file lines')]
    #[TestWith([false], 'JSON from an older journal')]
    public function test_claude_follows_named_files_only_in_the_nested_worktree(bool $usesLines): void
    {
        File::ensureDirectoryExists($this->checkout);

        File::put("{$this->checkout}/.gitignore", "copy/\n");
        File::put("{$this->checkout}/notes.md", "one\n");

        Process::path($this->checkout)->run(implode(' && ', [
            'git init -q . && git config user.email a@b.c && git config user.name Ada',
            'git add .gitignore notes.md && git commit -q -m First',
            'git worktree add -q -b nested copy',
        ]))->throw();

        posix_mkfifo("{$this->checkout}/steps", 0600);

        File::put("{$this->checkout}/journal-file-report.sh", <<<'SH'
            { cat "$1/names" "$1/1" "$3/copy/notes.md"; } > "$3/steps"
            SH);

        $follows = ["{$this->checkout}/notes.md", "{$this->checkout}/copy/notes.md"];

        $run = 'sh "$HOOK" claude PreToolUse < "$FOLDER/payload" && '
            .'echo two > "$FOLDER/notes.md" && echo three > "$FOLDER/copy/notes.md" && '
            .'sh "$HOOK" claude PostToolUse < "$FOLDER/payload" && cat "$FOLDER/steps"';

        $lines = $usesLines ? "journal-hook-files\n".implode("\n", $follows)."\n" : null;

        $printed = $this->runOnFiles($run, [
            'exitCode' => 0,
            'follows' => $follows,
        ], $lines)->throw()->output();

        $this->assertSame("{$this->checkout}/copy/notes.md\none\nthree\n", $printed);
    }

    public function test_the_new_files_of_a_merge_claude_only_names_are_reported_once_the_line_ended(): void
    {
        File::ensureDirectoryExists($this->checkout);

        posix_mkfifo("{$this->checkout}/steps", 0600);

        File::put("{$this->checkout}/journal-file-report.sh", <<<SH
            cd "\$1" && { cat names; ls; } > "{$this->checkout}/steps"
            SH);

        $lined = "{$this->checkout}/copy/lined.md";
        $created = ["{$this->checkout}/copy/new.md", $lined, "{$this->checkout}/copy/a new one.md"];

        $payload = json_encode([
            'session_id' => 'session-1',
            'cwd' => $this->checkout,
            'tool_name' => 'Bash',
            'tool_use_id' => 'toolu_1',
            'tool_response' => ['bashEditDiff' => [
                'changedFiles' => [...$created, "{$this->checkout}/copy/changed.md"],
                'createdFiles' => $created,
                'files' => [[
                    'filePath' => $lined,
                    'hunks' => [['lines' => ['+new']]],
                ]],
            ]],
        ], JSON_THROW_ON_ERROR);

        $run = 'printf %s "$MERGED" > "$FOLDER/payload"; sh "$HOOK" claude PostToolUse < "$FOLDER/payload"; '
            .'cat "$FOLDER/steps"';

        $printed = $this->runOnFiles($run, ['exitCode' => 0], environment: ['MERGED' => $payload])->throw()->output();

        $this->assertSame("{$this->checkout}/copy/new.md\n{$this->checkout}/copy/a new one.md\nnames\n", $printed);
    }

    public function test_claude_keeps_no_snapshot_for_its_starting_repository(): void
    {
        File::ensureDirectoryExists($this->checkout);

        Process::path($this->checkout)->run(['git', 'init', '-q'])->throw();

        $this->runOnFiles('sh "$HOOK" claude PreToolUse < "$FOLDER/payload"', [
            'exitCode' => 0,
            'follows' => ["{$this->checkout}/notes.md"],
        ])->throw();

        $this->assertDirectoryDoesNotExist("{$this->checkout}/kept-files");
    }

    public function test_only_what_was_kept_for_the_agent_itself_goes_with_its_turn(): void
    {
        $names = ['session-1.main.a', 'ended-session-1.main.b', 'session-1.helper.c', 'session-2.main.d'];

        foreach ($names as $name) {
            File::ensureDirectoryExists("{$this->checkout}/kept-files/{$name}");
        }

        $this->runOnFiles('sh "$HOOK" codex Stop < "$FOLDER/payload"', ['exitCode' => 0])->throw();

        $this->assertSame(
            ['ended-session-1.main.b', 'session-1.helper.c', 'session-2.main.d'],
            array_map(basename(...), File::directories("{$this->checkout}/kept-files")),
        );
    }

    /**
     * Runs a line with the hook of a shell tool on the user's machine, against a journal that gives the reply.
     *
     * @param  string  $line
     * @param  array<string, mixed>  $reply
     * @param  string|null  $fileLines
     * @param  array<string, string>  $environment  what the line's surroundings hold besides
     * @return ProcessResult
     */
    private function runOnFiles(
        string $line,
        array $reply,
        string|null $fileLines = null,
        array $environment = [],
    ): ProcessResult {
        File::copyDirectory(resource_path('terminal/lib'), "{$this->checkout}/lib");

        File::put("{$this->checkout}/router.php", self::ROUTER);

        File::put("{$this->checkout}/payload", json_encode([
            'session_id' => 'session-1',
            'cwd' => $this->checkout,
            'tool_name' => 'Bash',
            'tool_use_id' => 'toolu_1',
        ], JSON_THROW_ON_ERROR));

        $serverEnvironment = array_filter([
            'REPLY' => json_encode($reply, JSON_THROW_ON_ERROR),
            'FILE_LINES' => $fileLines,
        ]);

        $journal = MockServer::start("{$this->checkout}/router.php", $serverEnvironment);

        File::put("{$this->checkout}/origin", $journal->address()."\n");

        $result = Process::timeout(4)->env([
            'HOOK' => base_path('app/Drivers/resources/journal-hook.sh'),
            'FOLDER' => $this->checkout,
            'JOURNAL_PROJECT_ROOT' => $this->checkout,
            'JOURNAL_ORIGIN_FILE' => "{$this->checkout}/origin",
            'JOURNAL_TOKEN' => 'token',
            'JOURNAL_BUNDLE' => $this->checkout,
            'JOURNAL_SERVER_FOLDER' => $this->checkout,
            ...$environment,
        ])->run(['sh', '-c', $line]);

        $journal->stop();

        return $result;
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
     * @param  string  $provider  the name of the driver sending the hook
     * @param  string|null  $fileLines  the reply for a relay that accepts file lines
     * @return ProcessResult
     */
    private function relay(
        array $reply,
        string $hookType,
        string $payload = '{}',
        string|null $received = null,
        string|null $checkout = null,
        array $environment = [],
        int|null $startStatus = null,
        string $provider = 'claude',
        string|null $fileLines = null,
    ): ProcessResult {
        $folder = $checkout ?? sys_get_temp_dir().'/journal-hook-'.Str::random(8);
        $router = "{$folder}/router.php";

        File::ensureDirectoryExists($folder);

        File::put($router, self::ROUTER);

        $serverEnvironment = array_filter([
            'REPLY' => json_encode($reply, JSON_THROW_ON_ERROR),
            'FILE_LINES' => $fileLines,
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
            // A folder of its own, as an earlier run in the same container leaves what it read behind.
            'JOURNAL_CONTEXT_FOLDER' => "{$this->checkout}/context",
            ...$environment,
            'JOURNAL_CONTEXT_USAGE_READER' => base_path('app/Drivers/'.ucfirst($provider).'/resources/context-usage.jq'),
        ])
            ->input($payload)
            ->run(['sh', base_path('app/Drivers/resources/journal-hook.sh'), $provider, $hookType]);

        $journal->stop();

        if ($checkout === null) {
            File::deleteDirectory($folder);
        }

        return $result;
    }

    /**
     * Runs the hook with its input over a socket, as Claude Code gives it: its exit code and what it printed.
     *
     * @param  list<string>  $arguments
     * @param  string  $payload
     * @param  array<string, string>  $environment
     * @return array{int, string}
     */
    private function runOverSocket(array $arguments, string $payload, array $environment): array
    {
        $script = base_path('app/Drivers/resources/journal-hook.sh');
        [$driver, $input] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
        $streams = [$input, ['pipe', 'w'], ['redirect', 1]];
        $hook = proc_open(['sh', $script, ...$arguments], $streams, $pipes, env_vars: [...getenv(), ...$environment]);

        fclose($input);
        fwrite($driver, $payload);
        stream_socket_shutdown($driver, STREAM_SHUT_WR);

        $printed = stream_get_contents($pipes[1]);

        return [proc_close($hook), $printed];
    }

    /**
     * Waits until a program that goes on by itself wrote the file; false when it never does.
     */
    private function awaitFile(string $path): bool
    {
        for ($look = 0; $look < 200; $look++) {
            clearstatcache(true, $path);

            if (is_file($path) && filesize($path) > 0) {
                return true;
            }

            usleep(10_000);
        }

        return false;
    }

    /**
     * Runs the hook before a tool while no journal answers at its address.
     *
     * @param  string  $payload
     * @param  array<string, string>  $environment  how long it may try
     * @return ProcessResult
     */
    private function callWithoutJournal(string $payload, array $environment = ['JOURNAL_START_SECONDS' => '0']): ProcessResult
    {
        return $this->callAt('http://127.0.0.1:9', $payload, $environment);
    }

    /**
     * Runs the hook before a tool with a journal that refuses the connection so many times, and waits for no time.
     *
     * @param  int  $refusals
     * @param  string  $payload
     * @return array{ProcessResult, int} the result and how often the journal was called
     */
    private function callJournalBackAfter(int $refusals, string $payload): array
    {
        $folder = sys_get_temp_dir().'/'.Str::random(12);
        $curl = <<<SH
        #!/bin/sh
        cat > /dev/null
        printf 'try\n' >> "{$folder}/tries"
        [ "$(wc -l < "{$folder}/tries")" -gt {$refusals} ] || exit 7
        printf '{"exitCode":0}\n200'
        SH;

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/curl", $curl);
        File::put("{$folder}/sleep", "#!/bin/sh\n");
        File::chmod("{$folder}/curl", 0755);
        File::chmod("{$folder}/sleep", 0755);

        $result = $this->callAt('http://journal.invalid', $payload, ['PATH' => "{$folder}:".getenv('PATH')]);
        $tries = count(File::lines("{$folder}/tries")->filter()->all());

        File::deleteDirectory($folder);

        return [$result, $tries];
    }

    /**
     * Runs the hook before a tool with a journal at the address.
     *
     * @param  string  $address
     * @param  string  $payload
     * @param  array<string, string>  $environment  how long it may try
     * @return ProcessResult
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
