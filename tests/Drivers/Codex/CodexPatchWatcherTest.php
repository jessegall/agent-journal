<?php

declare(strict_types=1);

namespace Tests\Drivers\Codex;

use App\Drivers\Codex\CodexPatchWatcher;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;

#[Tests(CodexPatchWatcher::class)]
final class CodexPatchWatcherTest extends EngineTestCase
{
    public function test_each_file_of_the_patch_is_reported_with_its_items(): void
    {
        $patch = implode("\n", [
            '*** Begin Patch',
            '*** Update File: notes.md',
            '@@',
            ' kept',
            '-old',
            '+new',
            '*** Add File: fresh.md',
            '+hello',
            '*** Update File: old.md',
            '*** Move to: moved.md',
            '*** Delete File: gone.md',
            '*** End Patch',
        ]);

        $call = new HookCall('PostToolUse', ['tool_input' => ['command' => $patch]], ToolType::Write, toolName: new Some('apply_patch'), shellCall: None::create(), toolSummary: None::create());

        $changes = new CodexPatchWatcher()->changesOf($call);
        $actual = array_map(fn ($change) => $change->path, $changes);

        $this->assertSame([
            'notes.md',
            'fresh.md',
            'moved.md',
            'gone.md',
        ], $actual);

        $this->assertSame([1, 1], [$changes[0]->added, $changes[0]->removed]);
        $this->assertSame(FileChangeType::Create, $changes[1]->type);
        $this->assertSame(FileChangeType::Move, $changes[2]->type);
        $this->assertSame('old.md', $changes[2]->movedFromPath()->get());
        $this->assertSame(FileChangeType::Delete, $changes[3]->type);
    }
}
