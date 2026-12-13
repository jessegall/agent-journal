<?php

declare(strict_types=1);

namespace Tests\Drivers\Codex;

use App\Drivers\Codex\HookProtocol;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookResponse;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use PhpOption\None;
use PhpOption\Some;

#[Tests(HookProtocol::class)]
final class HookProtocolTest extends EngineTestCase
{
    private const string SAMPLE_CLASSIFY_IT = 'Classify the command';

    public function test_a_finished_tools_context_lines_go_to_the_hooks_json_output(): void
    {
        $hooks = new HookProtocol();
        $call = $hooks->callOf(['hook_event_name' => 'PostToolUse', 'tool_name' => 'Bash'], None::create());

        $reply = $hooks->replyOf($call, HookResponse::neutral(self::SAMPLE_CLASSIFY_IT));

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
}
