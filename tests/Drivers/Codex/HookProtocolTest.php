<?php

declare(strict_types=1);

namespace Tests\Drivers\Codex;

use App\Drivers\Codex\HookProtocol;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\States\Enums\HookType;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDelegation;

#[TestSubject(HookProtocol::class)]
final class HookProtocolTest extends EngineTestCase
{
    private const string CLASSIFY_REQUEST = 'Classify the command';

    /**
     * What Codex sends about the turn beside a request.
     */
    private const string TURN_META = 'x-codex-turn-metadata';

    #[TestWith(['siblings and nested children', 4])]
    #[TestWith(['follow-up, message, wait, interrupt and list', 1])]
    public function test_every_request_leads_to_the_thread_that_made_it(string $run, int $count): void
    {
        $recording = RecordedDelegation::named('codex', $run);

        $threads = array_map(static function (array $meta): string {
            $turn = $meta[self::TURN_META];

            return $turn['thread_id'] === $turn['session_id'] ? '' : $turn['thread_id'];
        }, $recording->requestMetas());

        $this->assertCount($count, $threads);
        $this->assertSame($threads, $recording->callersOfRequests(new HookProtocol()));
    }

    #[TestWith(['app server'])]
    #[TestWith(['siblings and nested children'])]
    public function test_a_child_names_the_thread_of_its_giver_and_a_nested_one_names_the_child_above_it(string $run): void
    {
        $givers = [];

        foreach (RecordedDelegation::named('codex', $run)->requestMetas() as $meta) {
            $turn = $meta[self::TURN_META];

            $givers[$turn['thread_id']] = $turn['parent_thread_id'] ?? '';
        }

        $root = array_search('', $givers, true);
        $children = array_keys($givers, $root, true);
        $nested = array_diff(array_keys($givers), $children, [$root]);

        $this->assertCount(2, $children);
        $this->assertCount(1, $nested);
        $this->assertContains($givers[array_first($nested)], $children);
    }

    public function test_a_refused_launch_starts_no_child(): void
    {
        $recording = RecordedDelegation::named('codex', 'refused launch');

        $this->assertCount(1, $recording->hooks('PreToolUse', 'collaborationspawn_agent'));
        $this->assertSame([], $recording->hooks('SubagentStart'));
        $this->assertSame([], $recording->launches());
    }

    public function test_a_follow_up_goes_on_in_a_new_turn_of_the_same_child_without_a_second_start_or_prompt(): void
    {
        $recording = RecordedDelegation::named('codex', 'follow-up, message, wait, interrupt and list');
        $stops = $recording->hooks('SubagentStop');

        $this->assertCount(1, $recording->hooks('SubagentStart'));
        $this->assertCount(1, $recording->hooks('UserPromptSubmit'));
        $this->assertCount(1, array_unique(array_column($stops, 'agent_id')));
        $this->assertCount(2, array_unique(array_column($stops, 'turn_id')));
    }

    public function test_claude_notices_and_answers_are_not_background_work_in_codex(): void
    {
        $hooks = new HookProtocol();

        $notice = $hooks->callOf([
            'hook_event_name' => 'UserPromptSubmit',
            'prompt' => '<task-notification><tool-use-id>abc</tool-use-id><summary>Done</summary></task-notification>',
        ]);

        $response = $hooks->callOf([
            'hook_event_name' => 'PostToolUse',
            'tool_name' => 'Bash',
            'tool_response' => 'Command running in background with ID: abc.',
        ]);

        $this->assertSame([], $notice->backgroundEnds);
        $this->assertFalse($response->isMovedToBackground);
    }

    public function test_only_a_used_tool_of_the_journal_shows_what_the_agent_loaded(): void
    {
        $hooks = new HookProtocol();

        $use = [
            'hook_event_name' => 'PostToolUse',
            'tool_name' => 'mcp__journal__tasks_create',
        ];

        $this->assertSame(['tasks_create'], $hooks->callOf($use)->loadedTools);

        $this->assertSame([], $hooks->callOf([
            ...$use,
            'tool_name' => 'Bash',
        ])->loadedTools);
    }

    public function test_a_resumed_session_is_read_as_a_resume_and_every_other_start_as_a_start(): void
    {
        $hooks = new HookProtocol();
        $events = [];

        foreach (['startup', 'resume', 'compact', 'clear'] as $source) {
            $events[$source] = $hooks->callOf([
                'hook_event_name' => 'SessionStart',
                'source' => $source,
            ], None::create())->event;
        }

        $this->assertSame([
            'startup' => HookType::SessionStarted->value,
            'resume' => HookType::SessionResumed->value,
            'compact' => HookType::SessionStarted->value,
            'clear' => HookType::SessionStarted->value,
        ], $events);
    }

    public function test_a_tool_whose_response_says_it_failed_is_reported_as_failed(): void
    {
        $hooks = new HookProtocol();
        $failed = [];

        foreach ([false, true] as $isError) {
            $failed[] = $hooks->callOf([
                'hook_event_name' => 'PostToolUse',
                'tool_name' => 'mcp__journal__messages_create',
                'tool_input' => ['to' => 'inbox:7'],
                'tool_response' => ['isError' => $isError],
            ], None::create())->isFailedTool;
        }

        $this->assertSame([false, true], $failed);
    }

    public function test_a_stop_refuses_the_tool_before_it_runs_and_ends_the_turn_after_it(): void
    {
        $hooks = new HookProtocol();
        $stop = new HookResponse(HookDecision::Stop, new Some('Stop working now.'));

        $replyAt = static fn (string $event): array => $hooks->replyOf(
            $hooks->callOf([
                'hook_event_name' => $event,
                'tool_name' => 'Bash',
            ], None::create()),
            $stop,
        )->toArray();

        $this->assertSame([
            'stderr' => 'Stop working now.',
            'exitCode' => 2,
        ], $replyAt('PreToolUse'));

        $this->assertSame(
            [
                'stdout' => '{"continue":false,"stopReason":"Stop working now."}',
                'exitCode' => 0,
            ],
            $replyAt('PostToolUse'),
        );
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
            new HookResponse(HookDecision::Neutral, context: new Some(self::CLASSIFY_REQUEST)),
        )->toArray();

        $output = json_decode($reply['stdout'], true)['hookSpecificOutput'];

        $this->assertSame(self::CLASSIFY_REQUEST, $output['additionalContext']);
    }

    public function test_each_tool_says_what_it_does_as_recorded_from_codex(): void
    {
        $hooks = new HookProtocol();
        $types = [];

        foreach (['apply_patch', 'Bash', 'mcp__journal__memory_weigh', 'web_search', 'webrun'] as $toolName) {
            $types[$toolName] = $hooks->callOf([
                'hook_event_name' => 'PreToolUse',
                'tool_name' => $toolName,
            ], None::create())->toolType;
        }

        $this->assertSame([
            'apply_patch' => ToolType::Write,
            'Bash' => ToolType::Shell,
            'mcp__journal__memory_weigh' => ToolType::Journal,
            'web_search' => ToolType::Web,
            'webrun' => ToolType::Web,
        ], $types);
    }

    public function test_a_patch_names_every_file_it_touches(): void
    {
        $patch = implode("\n", [
            '*** Begin Patch',
            '*** Update File: docs/notes.md',
            '@@',
            '-old',
            '+new',
            '*** Update File: src/Task.php',
            '*** Move to: src/Tasks/Task.php',
            '@@',
            '-old',
            '+new',
            '*** End Patch',
        ]);

        $payload = [
            'hook_event_name' => 'PreToolUse',
            'cwd' => '/work/app',
            'tool_name' => 'apply_patch',
            'tool_input' => ['command' => $patch],
        ];

        $call = new HookProtocol()->callOf($payload, new Some('/work/app'));

        $this->assertSame(['docs/notes.md', 'src/Tasks/Task.php', 'src/Task.php'], $call->targetFiles);
        $this->assertCount(3, $call->filePaths);
    }

    public function test_the_facts_of_a_finished_command_hold_its_one_text(): void
    {
        $facts = new HookProtocol()->toolUseOf([
            'hook_event_name' => 'PostToolUse',
            'tool_use_id' => 'call_1',
            'tool_input' => ['command' => 'ls'],
            'tool_response' => "a.txt\n",
        ]);

        $this->assertSame('call_1', $facts->toolUseId->get());
        $this->assertSame('a.txt', $facts->printed->get());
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

    public function test_a_recorded_web_search_names_its_words_and_the_pages_it_found(): void
    {
        $hooks = new HookProtocol();
        $call = $hooks->callOf(self::recordedPayload('web search'), None::create());
        $pages = $hooks->toolUseOf(self::recordedPayload('web search finished'))->webPages;

        $this->assertSame('official PHP programming language website', $call->toolSummary->get());

        $this->assertSame('php.net · GitHub', $pages[0]->title);
        $this->assertSame(['https://github.com/php.html', 'https://github.com/php'], array_column($pages, 'url'));
    }

    public function test_the_web_tool_names_every_search_and_the_addresses_it_opens(): void
    {
        $call = new HookProtocol()->callOf([
            'hook_event_name' => 'PreToolUse',
            'tool_name' => 'webrun',
            'tool_input' => [
                'search_query' => [['q' => 'php 8.6'], ['q' => 'php release']],
                'image_query' => [['q' => 'elephant']],
                'open' => [['ref_id' => 'turn0search0'], ['ref_id' => 'https://www.php.net']],
            ],
        ], None::create());

        $this->assertSame('php 8.6, php release, elephant, https://www.php.net', $call->toolSummary->get());
    }

    public function test_only_the_web_tool_finds_pages_and_only_those_on_the_web(): void
    {
        $answerOf = static fn (string $toolName, string $answer): array => [
            'tool_name' => $toolName,
            'tool_response' => $answer,
        ];

        $printed = $answerOf('Bash', 'Read this (https://www.php.net)');
        $script = $answerOf('webrun', "Run (javascript:alert(1))\nSee also (https://www.php.net)");

        $this->assertSame([], new HookProtocol()->toolUseOf($printed)->webPages);
        $this->assertSame([], new HookProtocol()->toolUseOf($script)->webPages);
    }

    public function test_a_page_keeps_the_brackets_of_its_title_and_its_address(): void
    {
        $pages = new HookProtocol()->toolUseOf([
            'tool_name' => 'webrun',
            'tool_response' => 'PHP (language) (https://en.wikipedia.org/wiki/PHP_(language))',
        ])->webPages;

        $this->assertSame('PHP (language)', $pages[0]->title);
        $this->assertSame('https://en.wikipedia.org/wiki/PHP_(language)', $pages[0]->url);
    }

    public function test_a_recorded_message_names_who_gets_it_and_not_its_encrypted_words(): void
    {
        $hooks = new HookProtocol();
        $message = self::recordedPayload('message to a subagent');

        $this->assertSame('ada', $hooks->callOf($message, None::create())->toolSummary->get());

        $message['tool_input']['target'] = '/root';

        $this->assertTrue($hooks->callOf($message, None::create())->toolSummary->isEmpty());
    }

    /**
     * A hook payload recorded from the driver.
     *
     * @param  string  $name
     * @return array<string, mixed>
     */
    private static function recordedPayload(string $name): array
    {
        $recording = json_decode((string) file_get_contents(base_path('tests/Recordings/Hooks/codex-hooks.json')), true);

        return $recording['payloads'][$name];
    }
}
