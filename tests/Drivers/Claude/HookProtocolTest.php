<?php

declare(strict_types=1);

namespace Tests\Drivers\Claude;

use App\Drivers\Claude\HookProtocol;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\Subagents\NativeSubagentIdentity;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Enums\HookType;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDelegation;

#[TestSubject(HookProtocol::class)]
final class HookProtocolTest extends EngineTestCase
{
    private const string SHELL_REFUSAL = 'No shell here';

    private const string CONTEXT_LINE = 'Read the note';

    private const string WRAPPED_COMMAND = 'journal-command-executor 1 ls';

    private const string DESCRIPTION = 'List files';

    public function test_what_claude_asks_its_user_comes_from_its_own_tools_alone(): void
    {
        $questions = ['questions' => [['question' => 'Which colour?'], ['question' => 'Which size?']]];

        $this->assertSame('Which colour?', $this->questionOf('AskUserQuestion', $questions)->get());

        $this->assertSame(
            __('core.drivers.claude.plan_question'),
            $this->questionOf('ExitPlanMode', ['plan' => '# The plan'])->get(),
        );

        $this->assertTrue($this->questionOf('Bash', ['command' => 'ls'])->isEmpty());
        $this->assertTrue($this->questionOf('AskUserQuestion', [])->isEmpty());
    }

    public function test_task_notifications_report_finished_commands_in_order(): void
    {
        $call = new HookProtocol()->callOf([
            'hook_event_name' => 'UserPromptSubmit',
            'prompt' => <<<'NOTICE'
                <task-notification><tool-use-id>first</tool-use-id>
                <status>failed</status><summary>Command failed (exit code -2)</summary></task-notification>
                <task-notification><tool-use-id>second</tool-use-id>
                <status>killed</status><summary>Command stopped</summary></task-notification>
                NOTICE,
        ]);

        [$first, $second] = $call->backgroundEnds;

        $this->assertCount(2, $call->backgroundEnds);
        $this->assertSame('first', $first->driverCallId);
        $this->assertSame(-2, $first->exitCode->get());
        $this->assertFalse($first->isStopped);
        $this->assertSame('second', $second->driverCallId);
        $this->assertTrue($second->exitCode->isEmpty());
        $this->assertTrue($second->isStopped);
    }

    public function test_a_monitor_that_goes_on_as_the_turn_stops_runs_beside_it(): void
    {
        $monitor = [
            'id' => 'm1',
            'type' => 'monitor',
            'status' => 'running',
            'command' => 'tail -f build.log',
        ];

        [$task] = HookProtocol::tasksBesideTurn(['background_tasks' => [$monitor]]);

        $this->assertTrue($task->isMonitor);
        $this->assertSame('tail -f build.log', $task->command->get());
        $this->assertSame([], HookProtocol::tasksBesideTurn(['background_tasks' => []]));
        $this->assertSame([], HookProtocol::tasksBesideTurn([]));
    }

    public function test_an_end_from_the_transcript_of_an_agent_at_work_is_reported_with_its_next_tool(): void
    {
        $call = new HookProtocol()->callOf([
            'hook_event_name' => 'PreToolUse',
            'tool_name' => 'Read',
            'journal_background_ends' => [
                '<task-notification><tool-use-id>first</tool-use-id><status>completed</status>'
                    .'<summary>ended (exit code 0)</summary></task-notification>',
            ],
        ]);

        $this->assertCount(1, $call->backgroundEnds);
        $this->assertSame('first', $call->backgroundEnds[0]->driverCallId);
        $this->assertSame(0, $call->backgroundEnds[0]->exitCode->get());
    }

    public function test_an_end_comes_with_what_its_command_printed_when_the_hook_sent_that(): void
    {
        $notice = '<task-notification><tool-use-id>%s</tool-use-id><status>completed</status>'
            .'<summary>ended</summary></task-notification>';

        [$first, $second] = new HookProtocol()->callOf([
            'hook_event_name' => 'PreToolUse',
            'tool_name' => 'Read',
            'journal_background_ends' => [sprintf($notice, 'first'), sprintf($notice, 'second')],
            'journal_background_outputs' => [
                'first' => 'done',
                'second' => 7,
            ],
        ])->backgroundEnds;

        $this->assertSame('done', $first->shownOutput());
        $this->assertSame('ended', $second->shownOutput());
    }

    public function test_the_calls_claude_refused_are_reported_with_the_next_hook(): void
    {
        $payload = [
            'hook_event_name' => 'PreToolUse',
            'tool_name' => 'Read',
        ];

        $call = new HookProtocol()->callOf([
            ...$payload,
            'journal_refused_calls' => ['toolu_1', 7, 'toolu_2'],
        ]);

        $this->assertSame(['toolu_1', 'toolu_2'], $call->refusedCallIds);
        $this->assertSame([], new HookProtocol()->callOf($payload)->refusedCallIds);
    }

    public function test_the_tools_of_the_journal_a_search_loaded_or_the_agent_used_are_reported_once_that_finished(): void
    {
        $hooks = new HookProtocol();
        $found = ['mcp__journal__tasks_create', 'WebSearch', 'mcp__journal__instructions_create'];

        $search = [
            'hook_event_name' => 'PostToolUse',
            'tool_name' => 'ToolSearch',
            'tool_response' => ['matches' => $found],
        ];

        $use = [
            'hook_event_name' => 'PostToolUse',
            'tool_name' => 'mcp__journal__tasks_create',
        ];

        $this->assertSame(['tasks_create', 'instructions_create'], $hooks->callOf($search)->loadedTools);
        $this->assertSame(['tasks_create'], $hooks->callOf($use)->loadedTools);

        $this->assertSame([], $hooks->callOf([
            ...$use,
            'tool_name' => 'Bash',
        ])->loadedTools);

        $this->assertSame([], $hooks->callOf([
            ...$use,
            'hook_event_name' => 'PreToolUse',
        ])->loadedTools);
    }

    public function test_a_background_answer_can_be_in_text_blocks(): void
    {
        $call = new HookProtocol()->callOf([
            'hook_event_name' => 'PostToolUse',
            'tool_name' => 'Bash',
            'tool_response' => [[
                'type' => 'text',
                'text' => 'Command running in background with ID: abc.',
            ]],
        ]);

        $this->assertTrue($call->isMovedToBackground);
    }

    public function test_a_successful_monitor_continues_in_the_background(): void
    {
        $call = new HookProtocol()->callOf([
            'hook_event_name' => 'PostToolUse',
            'tool_name' => 'Monitor',
            'tool_input' => ['command' => 'tail -f build.log'],
            'tool_response' => [
                'taskId' => 'bjpjop210',
                'timeoutMs' => 60000,
                'persistent' => false,
            ],
        ]);

        $this->assertTrue($call->isMovedToBackground);
    }

    public function test_a_monitor_event_is_not_a_background_end(): void
    {
        $call = new HookProtocol()->callOf([
            'hook_event_name' => 'UserPromptSubmit',
            'prompt' => '<task-notification><task-id>bidomgrz4</task-id>'
                .'<summary>Monitor event: "watch"</summary><event>one line</event></task-notification>',
        ]);

        $this->assertSame([], $call->backgroundEnds);
    }

    public function test_a_refused_tool_ends_with_two_and_its_reason(): void
    {
        $hooks = new HookProtocol();

        $call = $hooks->callOf([
            'hook_event_name' => 'PreToolUse',
            'tool_name' => 'Bash',
        ], None::create());

        $refused = new HookResponse(HookDecision::Deny, Some::create(self::SHELL_REFUSAL));
        $reply = $hooks->replyOf($call, $refused)->toArray();

        $this->assertSame([
            'stderr' => self::SHELL_REFUSAL,
            'exitCode' => 2,
        ], $reply);
    }

    public function test_a_file_in_the_worktree_of_a_native_child_names_that_child_whole_or_from_the_project(): void
    {
        $hooks = new HookProtocol();
        $whole = '/projects/site/.claude/worktrees/agent-a1b2/app/x.md';

        $this->assertSame('a1b2', $hooks->nativeOfWorktree($whole)->get());
        $this->assertSame('a1b2', $hooks->nativeOfWorktree('.claude/worktrees/agent-a1b2/app/x.md')->get());
        $this->assertSame('app/x.md', $hooks->pathInNativeWorktree('.claude/worktrees/agent-a1b2/app/x.md'));
        $this->assertTrue($hooks->nativeOfWorktree('.claude/worktrees/menus/app/x.md')->isEmpty());
        $this->assertTrue($hooks->nativeOfWorktree('/projects/site/app/x.md')->isEmpty());
    }

    public function test_a_stop_ends_the_turn_with_its_reason_and_refuses_the_tool_that_is_about_to_run(): void
    {
        $stop = [
            'continue' => false,
            'stopReason' => self::SHELL_REFUSAL,
        ];

        $refusal = [
            'hookEventName' => 'PreToolUse',
            'permissionDecision' => 'deny',
            'permissionDecisionReason' => self::SHELL_REFUSAL,
        ];

        $this->assertSame([
            ...$stop,
            'hookSpecificOutput' => $refusal,
        ], $this->stoppedAt('PreToolUse'));

        $this->assertSame($stop, $this->stoppedAt('PostToolUse'));
    }

    /**
     * What Claude reads when the turn is stopped at a shell command, at the hook with the name.
     *
     * @param  string  $event
     * @return array<string, mixed>
     */
    private function stoppedAt(string $event): array
    {
        $hooks = new HookProtocol();
        $response = new HookResponse(HookDecision::Stop, Some::create(self::SHELL_REFUSAL));

        $call = $hooks->callOf([
            'hook_event_name' => $event,
            'tool_name' => 'Bash',
        ], None::create());

        $reply = $hooks->replyOf($call, $response)->toArray();

        $this->assertSame(0, $reply['exitCode']);

        return json_decode($reply['stdout'], true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_a_rewritten_shell_line_replaces_the_command_of_the_tool_input(): void
    {
        $hooks = new HookProtocol();

        $call = $hooks->callOf([
            'hook_event_name' => 'PreToolUse',
            'tool_name' => 'Bash',
            'tool_use_id' => 'toolu_1',
            'tool_input' => [
                'command' => 'ls',
                'description' => self::DESCRIPTION,
            ],
        ], None::create());

        $reply = $hooks->replyOf($call, new HookResponse(
            HookDecision::Neutral,
            None::create(),
            Some::create(self::WRAPPED_COMMAND),
            Some::create(self::CONTEXT_LINE),
        ))->toArray();

        $output = json_decode($reply['stdout'], true)['hookSpecificOutput'];

        $this->assertSame('allow', $output['permissionDecision']);

        $this->assertSame([
            'command' => self::WRAPPED_COMMAND,
            'description' => self::DESCRIPTION,
            'timeout' => 30_000,
        ], $output['updatedInput']);

        $this->assertSame(self::CONTEXT_LINE, $output['additionalContext']);
        $this->assertSame(0, $reply['exitCode']);
    }

    public function test_a_rewritten_shell_line_of_a_native_agent_keeps_its_own_time_limit(): void
    {
        $hooks = new HookProtocol();

        $call = $hooks->callOf([
            'hook_event_name' => 'PreToolUse',
            'agent_id' => 'a63b',
            'tool_name' => 'Bash',
            'tool_use_id' => 'toolu_1',
            'tool_input' => [
                'command' => 'ls',
                'timeout' => 600_000,
            ],
        ], None::create());

        $reply = $hooks->replyOf($call, new HookResponse(
            HookDecision::Neutral,
            None::create(),
            Some::create(self::WRAPPED_COMMAND),
        ))->toArray();

        $this->assertSame([
            'command' => self::WRAPPED_COMMAND,
            'timeout' => 600_000,
        ], json_decode($reply['stdout'] ?? '', true)['hookSpecificOutput']['updatedInput']);
    }

    public function test_a_rewritten_shell_line_started_in_the_background_keeps_its_own_time_limit(): void
    {
        $hooks = new HookProtocol();

        $call = $hooks->callOf([
            'hook_event_name' => 'PreToolUse',
            'tool_name' => 'Bash',
            'tool_use_id' => 'toolu_1',
            'tool_input' => [
                'command' => 'ls',
                'timeout' => 900_000,
                'run_in_background' => true,
            ],
        ], None::create());

        $reply = $hooks->replyOf($call, new HookResponse(
            HookDecision::Neutral,
            None::create(),
            Some::create(self::WRAPPED_COMMAND),
        ))->toArray();

        $this->assertSame([
            'command' => self::WRAPPED_COMMAND,
            'timeout' => 900_000,
            'run_in_background' => true,
        ], json_decode($reply['stdout'] ?? '', true)['hookSpecificOutput']['updatedInput']);
    }

    public function test_a_tool_requests_context_lines_go_to_the_hooks_json_output(): void
    {
        $hooks = new HookProtocol();

        $call = $hooks->callOf([
            'hook_event_name' => 'PreToolUse',
            'tool_name' => 'Bash',
        ], None::create());

        $reply = $hooks->replyOf(
            $call,
            new HookResponse(HookDecision::Neutral, context: new Some(self::CONTEXT_LINE)),
        )->toArray();

        $output = json_decode($reply['stdout'], true)['hookSpecificOutput'];

        $this->assertSame(self::CONTEXT_LINE, $output['additionalContext']);
        $this->assertArrayNotHasKey('permissionDecision', $output);
    }

    public function test_a_finished_tools_context_lines_go_to_the_hooks_json_output(): void
    {
        $hooks = new HookProtocol();

        $call = $hooks->callOf([
            'hook_event_name' => 'PostToolUse',
            'tool_name' => 'Bash',
        ], None::create());

        $reply = $hooks->replyOf(
            $call,
            new HookResponse(HookDecision::Neutral, context: new Some(self::CONTEXT_LINE)),
        )->toArray();

        $output = json_decode($reply['stdout'], true)['hookSpecificOutput'];

        $this->assertSame([
            'hookEventName' => 'PostToolUse',
            'additionalContext' => self::CONTEXT_LINE,
        ], $output);
    }

    public function test_a_command_that_failed_is_a_finished_one_and_is_answered_under_its_own_event(): void
    {
        $hooks = new HookProtocol();

        $payload = [
            'hook_event_name' => 'PostToolUseFailure',
            'tool_name' => 'Bash',
            'tool_use_id' => 'toolu_1',
            'tool_input' => ['command' => 'cat missing.txt'],
            'error' => "Exit code 1\ncat: missing.txt: No such file or directory",
        ];

        $call = $hooks->callOf($payload, None::create());

        $this->assertTrue($call->isOf(HookType::ToolFinished));
        $this->assertTrue($call->isFailedTool);
        $this->assertSame($payload['error'], $call->shellCall->get()->output->get());

        $reply = $hooks->replyOf(
            $call,
            new HookResponse(HookDecision::Neutral, context: new Some(self::CONTEXT_LINE)),
        )->toArray();

        $this->assertSame([
            'hookEventName' => 'PostToolUseFailure',
            'additionalContext' => self::CONTEXT_LINE,
        ], json_decode($reply['stdout'], true)['hookSpecificOutput']);
    }

    public function test_context_lines_go_to_standard_output(): void
    {
        $hooks = new HookProtocol();
        $call = $hooks->callOf(['hook_event_name' => 'UserPromptSubmit'], None::create());

        $reply = $hooks->replyOf(
            $call,
            new HookResponse(HookDecision::Neutral, context: new Some(self::CONTEXT_LINE)),
        )->toArray();

        $this->assertSame([
            'stdout' => self::CONTEXT_LINE,
            'exitCode' => 0,
        ], $reply);
    }

    public function test_shown_context_lines_stand_in_the_message_to_the_user_too(): void
    {
        $hooks = new HookProtocol();
        $response = new HookResponse(HookDecision::Neutral, context: Some::create(self::CONTEXT_LINE));

        foreach (['PreToolUse', 'PostToolUse', 'UserPromptSubmit', 'SessionStart'] as $event) {
            $call = $hooks->callOf([
                'hook_event_name' => $event,
                'tool_name' => 'Bash',
            ], None::create());

            $answered = $hooks->replyOf($call, $response);
            $reply = $hooks->withShownContext($answered, $call, $response)->toArray();

            $this->assertSame([
                'hookSpecificOutput' => [
                    'hookEventName' => $event,
                    'additionalContext' => self::CONTEXT_LINE,
                ],
                'systemMessage' => self::CONTEXT_LINE,
            ], json_decode($reply['stdout'], true));
        }
    }

    public function test_an_answer_without_context_lines_or_a_refusal_shows_nothing_more(): void
    {
        $hooks = new HookProtocol();
        $call = $hooks->callOf(['hook_event_name' => 'Stop'], None::create());

        foreach ([
            HookResponse::neutral(),
            new HookResponse(HookDecision::Deny, Some::create('Answer first.')),
        ] as $response) {
            $reply = $hooks->replyOf($call, $response);

            $this->assertSame($reply, $hooks->withShownContext($reply, $call, $response));
        }
    }

    public function test_each_tool_says_what_it_does_as_recorded_from_claude(): void
    {
        $hooks = new HookProtocol();
        $types = [];

        foreach ([
            'Read',
            'ToolSearch',
            'Task',
            'Write',
            'Bash',
            'mcp__journal__memory_weigh',
            'TodoWrite',
        ] as $toolName) {
            $types[$toolName] = $hooks->callOf([
                'hook_event_name' => 'PreToolUse',
                'tool_name' => $toolName,
            ], None::create())->toolType;
        }

        $this->assertSame([
            'Read' => ToolType::Read,
            'ToolSearch' => ToolType::Read,
            'Task' => ToolType::Agent,
            'Write' => ToolType::Write,
            'Bash' => ToolType::Shell,
            'mcp__journal__memory_weigh' => ToolType::Journal,
            'TodoWrite' => ToolType::Other,
        ], $types);
    }

    public function test_an_edit_names_its_file_from_the_root_of_the_project_wherever_the_agent_is(): void
    {
        $hooks = new HookProtocol();
        $project = new Some('/work/app');
        $targets = [];

        foreach ([
            'Edit' => ['file_path' => '/work/app/docs/notes.md'],
            'Write' => ['file_path' => 'notes.md'],
            'MultiEdit' => ['file_path' => '/work/app/docs/../src/Task.php'],
            'NotebookEdit' => ['notebook_path' => '/work/application/plan.ipynb'],
            'Read' => ['file_path' => '/work/app/docs/notes.md'],
        ] as $toolName => $input) {
            $payload = [
                'hook_event_name' => 'PreToolUse',
                'cwd' => '/work/app/docs',
                'tool_name' => $toolName,
                'tool_input' => $input,
            ];

            $targets[$toolName] = $hooks->callOf($payload, $project)->targetFiles;
        }

        $this->assertSame([
            'Edit' => ['docs/notes.md'],
            'Write' => ['docs/notes.md'],
            'MultiEdit' => ['src/Task.php'],
            'NotebookEdit' => ['/work/application/plan.ipynb'],
            'Read' => [],
        ], $targets);
    }

    public function test_the_facts_of_a_finished_command_hold_its_call_and_what_it_printed(): void
    {
        $facts = new HookProtocol()->toolUseOf([
            'hook_event_name' => 'PostToolUse',
            'tool_use_id' => 'toolu_1',
            'tool_input' => ['command' => 'ls'],
            'tool_response' => [
                'stdout' => "a.txt\n",
                'stderr' => 'late',
            ],
        ]);

        $this->assertSame('toolu_1', $facts->toolUseId->get());
        $this->assertSame(['command' => 'ls'], json_decode($facts->input, true));
        $this->assertStringContainsString('a.txt', $facts->printed->get());
        $this->assertStringContainsString('late', $facts->printed->get());
    }

    public function test_a_recorded_web_search_names_the_pages_it_found(): void
    {
        $pages = new HookProtocol()->toolUseOf(self::recordedPayload('web search finished'))->webPages;

        $this->assertCount(3, $pages);
        $this->assertSame('https://vite.dev/blog/announcing-vite7', $pages[0]->url);
        $this->assertSame('announcing vite7', $pages[0]->title);
    }

    public function test_an_answer_names_no_address_that_is_no_web_page(): void
    {
        $content = [[
            'title' => 'Run',
            'url' => 'javascript:alert(1)',
        ]];

        $toolUse = new HookProtocol()->toolUseOf(['tool_response' => ['results' => [['content' => $content]]]]);

        $this->assertSame([], $toolUse->webPages);
    }

    public function test_output_of_an_unknown_shape_is_printed_whole_and_an_empty_one_is_none(): void
    {
        $hooks = new HookProtocol();
        $unknown = $hooks->toolUseOf(['tool_response' => ['matches' => 3]]);

        $silent = $hooks->toolUseOf(['tool_response' => [
            'stdout' => '',
            'stderr' => '',
        ]]);

        $this->assertSame(['matches' => 3], json_decode($unknown->printed->get(), true));
        $this->assertTrue($silent->printed->isEmpty());
        $this->assertTrue($silent->toolUseId->isEmpty());
    }

    public function test_a_recorded_native_child_start_and_stop_read_as_one_child(): void
    {
        $hooks = new HookProtocol();

        $start = $hooks->nativeOf(self::recordedPayload('subagent start'))->get();
        $stop = $hooks->nativeOf(self::recordedPayload('subagent stop'))->get();

        $this->assertTrue($start->isStarted);
        $this->assertFalse($stop->isStarted);
        $this->assertSame($start->occurrence, $stop->occurrence);
        $this->assertSame($start->session, $stop->session);
        $this->assertTrue($start->name->isSameAs($stop->name));
    }

    public function test_the_recorded_start_is_a_native_tool_and_reports_no_child_itself(): void
    {
        $hooks = new HookProtocol();
        $start = self::recordedPayload('subagent launch');

        $this->assertSame(ToolType::Agent, $hooks->callOf($start, None::create())->toolType);
        $this->assertTrue($hooks->nativeOf($start)->isEmpty());
    }

    public function test_a_recorded_tool_call_of_a_child_and_the_finish_of_its_start_name_the_same_child(): void
    {
        $hooks = new HookProtocol();

        $calling = $hooks->callingNativeOf(self::recordedPayload('subagent tool call'))->get();
        $dispatched = $hooks->dispatchedNativeOf(self::recordedPayload('subagent launched'))->get();

        $this->assertEquals($calling, $dispatched);
        $this->assertTrue($hooks->callingNativeOf(self::recordedPayload('subagent launch'))->isEmpty());
        $this->assertTrue($hooks->dispatchedNativeOf(self::recordedPayload('subagent launch'))->isEmpty());
    }

    /**
     * A hook payload recorded from the driver.
     *
     * @param  string  $name
     * @return array<string, mixed>
     */
    private static function recordedPayload(string $name): array
    {
        $recording = json_decode((string) file_get_contents(base_path('tests/Recordings/Hooks/claude-hooks.json')), true);

        return $recording['payloads'][$name];
    }

    public function test_a_message_to_a_child_and_one_of_the_child_to_its_agent_name_the_same_child(): void
    {
        $toChild = self::sentMessage('child-1');

        $ofChild = [
            ...self::sentMessage('main'),
            'agent_id' => 'child-1',
        ];

        $sent = new HookProtocol()->nativeMessageOf($toChild)->get();
        $received = new HookProtocol()->nativeMessageOf($ofChild)->get();

        $this->assertSame('Use the word the shop uses.', $sent->words);
        $this->assertEquals($sent->child, $received->child);
        $this->assertSame([false, true], [$sent->isByChild, $received->isByChild]);
    }

    public function test_a_message_that_was_only_asked_for_or_goes_between_two_children_is_none_of_an_agent_and_its_child(): void
    {
        $asked = [
            ...self::sentMessage('child-1'),
            'hook_event_name' => 'PreToolUse',
            'tool_response' => [],
        ];

        $between = [
            ...self::sentMessage('child-2'),
            'agent_id' => 'child-1',
        ];

        foreach ([$asked, $between] as $payload) {
            $this->assertTrue(new HookProtocol()->nativeMessageOf($payload)->isEmpty());
        }
    }

    /**
     * What Claude reports after its message tool wrote to the recipient.
     *
     * @param  string  $recipient
     * @return array<string, mixed>
     */
    private static function sentMessage(string $recipient): array
    {
        return [
            'hook_event_name' => 'PostToolUse',
            'session_id' => 'session-1',
            'tool_name' => 'SendMessage',
            'tool_input' => [
                'to' => $recipient,
                'message' => 'Use the word the shop uses.',
            ],
            'tool_response' => ['success' => true],
        ];
    }

    public function test_every_request_of_siblings_and_nested_children_leads_to_the_child_that_made_it(): void
    {
        $recording = RecordedDelegation::named('claude', 'siblings and nested children');

        $callers = $recording->callersOfRequests(new HookProtocol());

        $this->assertCount(5, $recording->requestMetas());
        $this->assertCount(5, $callers);
        $this->assertSame('', $callers[4]);
        $this->assertCount(5, array_unique($callers));
    }

    public function test_the_provider_names_the_launch_and_the_giver_of_each_child(): void
    {
        $recording = RecordedDelegation::named('claude', 'siblings and nested children');
        $hooks = new HookProtocol();
        $givers = [];

        foreach ($recording->hooks('PreToolUse', 'Agent') as $launch) {
            $givers[$launch['tool_use_id']] = $hooks->callingNativeOf($launch)
                ->map(static fn (NativeSubagentIdentity $child): string => $child->occurrence)
                ->getOrElse('');
        }

        foreach ($recording->launches() as $launch) {
            $this->assertSame($launch['parent_task_id'] ?? '', $givers[$launch['tool_use_id']]);
        }

        foreach ($recording->hooks('SubagentStart') as $start) {
            $this->assertArrayNotHasKey('tool_use_id', $start);
        }
    }

    public function test_a_message_starts_the_same_child_again_and_its_result_starts_its_agent(): void
    {
        $recording = RecordedDelegation::named('claude', 'background child and a message to it');

        $this->assertSame(['child-1', 'child-1'], array_column($recording->hooks('SubagentStart'), 'agent_id'));
        $this->assertSame(['child-1', 'child-1'], $recording->callersOfRequests(new HookProtocol()));

        $prompts = array_column($recording->hooks('UserPromptSubmit'), 'prompt');

        $this->assertCount(3, $prompts);
        $this->assertFalse(HookProtocol::isDriverFeedback($prompts[0]));
        $this->assertSame(['<task-notification>', '<task-notification>'], array_slice($prompts, 1));
        $this->assertTrue(HookProtocol::isDriverFeedback($prompts[1]));
    }

    public function test_a_refused_launch_starts_no_child(): void
    {
        $recording = RecordedDelegation::named('claude', 'refused launch');

        $this->assertCount(1, $recording->hooks('PreToolUse', 'Agent'));
        $this->assertSame([], $recording->hooks('SubagentStart'));
        $this->assertSame([], $recording->launches());
    }

    #[TestWith(['ToolSearch', ['query' => 'select:Read'], []])]
    #[TestWith(['Bash', ['command' => 'cat /work/notes.md'], []])]
    #[TestWith(['Edit', ['file_path' => 'notes.md'], ['notes.md']])]
    #[TestWith(['Glob', ['pattern' => '/work/*.md'], ['/work/*.md']])]
    #[TestWith(['Read', ['file_path' => '/work/notes.md'], ['/work/notes.md']])]
    #[TestWith([
        'Grep',
        [
            'pattern' => 'path',
            'path' => '../docs',
        ],
        ['../docs'],
    ])]
    public function test_a_file_tool_names_the_paths_it_is_given(string $tool, array $input, array $paths): void
    {
        $call = new HookProtocol()->callOf([
            'hook_event_name' => 'PreToolUse',
            'cwd' => '/work/app',
            'tool_name' => $tool,
            'tool_input' => $input,
        ]);

        $this->assertSame($paths, $call->filePaths);
    }

    /**
     * What Claude asks its user with the tool.
     *
     * @param  string  $tool
     * @param  array<string, mixed>  $input
     * @return Option<string>
     */
    private function questionOf(string $tool, array $input): Option
    {
        return new HookProtocol()->callOf([
            'hook_event_name' => 'PreToolUse',
            'session_id' => 'one',
            'tool_name' => $tool,
            'tool_input' => $input,
        ])->question;
    }
}
