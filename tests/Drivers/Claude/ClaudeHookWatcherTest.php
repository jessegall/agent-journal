<?php

declare(strict_types=1);

namespace Tests\Drivers\Claude;

use App\Drivers\Claude\ClaudeHookWatcher;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ClaudeHookWatcher::class)]
final class ClaudeHookWatcherTest extends EngineTestCase
{
    public function test_a_finished_edit_reports_its_file_with_the_patch_items(): void
    {
        $payload = ['tool_response' => [
            'filePath' => '/work/notes.md',
            'structuredPatch' => [['lines' => [' kept', '-old', '+new']]],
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

    public function test_a_shell_line_reports_the_files_claude_lists_with_it(): void
    {
        $edited = ['filePath' => '/work/notes.md', 'hunks' => [['lines' => [' kept', '-old', '+new']], ['lines' => ['+last']]]];
        $made = ['filePath' => '/work/new.md', 'hunks' => [['lines' => ['+one']]], 'created' => true];

        $changes = new ClaudeHookWatcher()->changesOf($this->shellCallWith([
            'files' => [$edited, $made],
            'changedFiles' => ['/work/notes.md', '/work/new.md', '/work/gone.md', '/work/sixth.md'],
            'createdFiles' => ['/work/new.md'],
            'deletedFiles' => ['/work/gone.md'],
            'moreFiles' => 2,
        ]));

        $found = array_map(
            static fn (FileChangeData $change): array => [$change->path, $change->type, $change->added, $change->removed],
            $changes,
        );

        $this->assertSame([
            ['/work/notes.md', FileChangeType::Update, 2, 1],
            ['/work/new.md', FileChangeType::Create, 1, 0],
            ['/work/gone.md', FileChangeType::Delete, 0, 0],
            ['/work/sixth.md', FileChangeType::Update, 0, 0],
        ], $found);
    }

    public function test_a_shell_line_claude_saw_change_nothing_reports_nothing(): void
    {
        $moved = $this->shellCallWith(['files' => [], 'moreFiles' => 0, 'skipped' => true]);
        $read = new HookCall('PostToolUse', ['tool_response' => ['stdout' => 'x']], ToolType::Shell, toolName: new Some('Bash'), shellCall: None::create(), toolSummary: None::create());

        $this->assertSame([], new ClaudeHookWatcher()->changesOf($moved));
        $this->assertSame([], new ClaudeHookWatcher()->changesOf($read));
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
            'structuredPatch' => [['lines' => ['+new']]],
        ]];

        $call = new HookCall('SomethingNew', $payload, ToolType::Write, toolName: new Some('Edit'), shellCall: None::create(), toolSummary: None::create());

        $this->assertSame([], new ClaudeHookWatcher()->changesOf($call));
    }

    /**
     * The finished hook call of a shell line, with what Claude lists of the files it changed.
     *
     * @param  array<string, mixed>  $edits
     * @return HookCall
     */
    private function shellCallWith(array $edits): HookCall
    {
        $payload = ['tool_response' => ['stdout' => 'done', 'bashEditDiff' => $edits]];

        return new HookCall(
            'PostToolUse',
            $payload,
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );
    }
}
