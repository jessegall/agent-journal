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
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;

#[Tests(HookProtocol::class)]
final class HookProtocolTest extends EngineTestCase
{
    private const string SAMPLE_CLASSIFY_IT = 'Classify the command';

    public function test_a_resumed_session_is_heard_as_a_resume_and_every_other_start_as_a_start(): void
    {
        $hooks = new HookProtocol();
        $events = [];

        foreach ([
            'startup',
            'resume',
            'compact',
            'clear',
        ] as $source) {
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

    public function test_a_finished_tools_context_lines_go_to_the_hooks_json_output(): void
    {
        $hooks = new HookProtocol();
        $call = $hooks->callOf(['hook_event_name' => 'PostToolUse', 'tool_name' => 'Bash'], None::create());

        $reply = $hooks->replyOf($call, new HookResponse(HookDecision::Neutral, context: new Some(self::SAMPLE_CLASSIFY_IT)));

        $output = json_decode($reply['stdout'], true)['hookSpecificOutput'];

        $this->assertSame(self::SAMPLE_CLASSIFY_IT, $output['additionalContext']);
    }

    public function test_each_tool_says_what_it_does_as_recorded_from_codex(): void
    {
        $hooks = new HookProtocol();
        $types = [];

        foreach ([
            'apply_patch',
            'Bash',
            'mcp__journal__memory_weigh',
            'web_search',
        ] as $toolName) {
            $types[$toolName] = $hooks->callOf([
                'hook_event_name' => 'PreToolUse',
                'tool_name' => $toolName,
            ], None::create())->toolType;
        }

        $this->assertSame([
            'apply_patch' => ToolType::Write,
            'Bash' => ToolType::Shell,
            'mcp__journal__memory_weigh' => ToolType::Journal,
            'web_search' => ToolType::Other,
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
            'tool_input' => [
                'command' => $patch,
            ],
        ];

        $call = new HookProtocol()->callOf($payload, new Some('/work/app'));

        $this->assertSame(['docs/notes.md', 'src/Tasks/Task.php', 'src/Task.php'], $call->targetFiles);
    }

    public function test_the_facts_of_a_finished_command_hold_its_one_text(): void
    {
        $facts = new HookProtocol()->toolUseOf([
            'hook_event_name' => 'PostToolUse',
            'tool_use_id' => 'call_1',
            'tool_input' => [
                'command' => 'ls',
            ],
            'tool_response' => "a.txt\n",
        ]);

        $this->assertSame('call_1', $facts->toolUseId->get());
        $this->assertSame('a.txt', $facts->printed->get());
    }

    public function test_a_recorded_native_child_start_and_stop_read_as_one_child(): void
    {
        $hooks = new HookProtocol();

        $start = $hooks->nativeSubagentOf(self::recordedPayload('subagent start'))->get();
        $stop = $hooks->nativeSubagentOf(self::recordedPayload('subagent stop'))->get();

        $this->assertTrue($start->started);
        $this->assertFalse($stop->started);
        $this->assertSame($start->occurrence, $stop->occurrence);
        $this->assertSame($start->session, $stop->session);
        $this->assertTrue($start->name->isSameAs($stop->name));
    }

    public function test_the_recorded_launch_is_a_subagent_tool_and_reports_no_child_itself(): void
    {
        $hooks = new HookProtocol();
        $launch = self::recordedPayload('subagent launch');

        $this->assertSame(ToolType::Subagent, $hooks->callOf($launch, None::create())->toolType);
        $this->assertTrue($hooks->nativeSubagentOf($launch)->isEmpty());
    }

    /**
     * A hook payload recorded from the program.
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
