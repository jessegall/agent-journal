<?php

declare(strict_types=1);

namespace Tests\Drivers\Claude;

use App\Drivers\Claude\ClaudeHookWatcher;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;

#[Tests(ClaudeHookWatcher::class)]
final class ClaudeHookWatcherTest extends EngineTestCase
{
    public function test_a_finished_edit_reports_its_file_with_the_patch_items(): void
    {
        $payload = ['tool_response' => [
            'filePath' => '/work/notes.md',
            'structuredPatch' => [
                [
                    'lines' => [
                        ' kept',
                        '-old',
                        '+new',
                    ],
                ],
            ],
        ]];

        $call = new HookCall('PostToolUse', $payload, ToolType::Write, toolName: new Some('Edit'), shellCall: None::create(), toolSummary: None::create());

        $changes = new ClaudeHookWatcher()->changesOf($call);

        $this->assertCount(1, $changes);
        $this->assertSame('/work/notes.md', $changes[0]->path);
        $this->assertSame(FileChangeType::Update, $changes[0]->type);
        $this->assertSame([1, 1], [$changes[0]->added, $changes[0]->removed]);
        $this->assertSame(FileChangeEntryData::REMOVED, $changes[0]->entries[1]->type);
    }

    public function test_a_created_file_reports_every_line_as_added(): void
    {
        $payload = ['tool_response' => [
            'type' => 'create',
            'filePath' => '/work/new.md',
            'content' => "one\ntwo\n",
        ]];

        $call = new HookCall('PostToolUse', $payload, ToolType::Write, toolName: new Some('Write'), shellCall: None::create(), toolSummary: None::create());

        $changes = new ClaudeHookWatcher()->changesOf($call);

        $this->assertSame(FileChangeType::Create, $changes[0]->type);
        $this->assertSame(2, $changes[0]->added);
    }

    public function test_a_tool_that_changes_no_file_reports_nothing(): void
    {
        $call = new HookCall('PostToolUse', ['tool_response' => []], ToolType::Read, toolName: new Some('Read'), shellCall: None::create(), toolSummary: None::create());

        $this->assertSame([], new ClaudeHookWatcher()->changesOf($call));
    }

    public function test_an_event_the_journal_does_not_know_reports_nothing(): void
    {
        $payload = ['tool_response' => [
            'filePath' => '/work/notes.md',
            'structuredPatch' => [
                [
                    'lines' => [
                        '+new',
                    ],
                ],
            ],
        ]];

        $call = new HookCall('SomethingNew', $payload, ToolType::Write, toolName: new Some('Edit'), shellCall: None::create(), toolSummary: None::create());

        $this->assertSame([], new ClaudeHookWatcher()->changesOf($call));
    }
}
