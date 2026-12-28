<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\NoFileWatcher;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoFileWatcher::class)]
final class NoFileWatcherTest extends EngineTestCase
{
    public function test_a_hook_call_reports_no_changes(): void
    {
        $call = new HookCall('PostToolUse', [], ToolType::Shell, toolName: new Some('Bash'), shellCall: None::create(), toolSummary: None::create());

        $this->assertSame([], new NoFileWatcher()->changesOf($call));
    }
}
