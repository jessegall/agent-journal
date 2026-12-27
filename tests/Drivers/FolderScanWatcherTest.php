<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\FolderScanWatcher;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FolderScanWatcher::class)]
final class FolderScanWatcherTest extends EngineTestCase
{
    public function test_hook_calls_carry_no_changes_as_the_container_reports_them(): void
    {
        $call = new HookCall('PostToolUse', [], ToolType::Shell, toolName: new Some('Bash'), shellCall: None::create(), toolSummary: None::create());

        $this->assertSame([], new FolderScanWatcher()->changesOf($call));
    }
}
