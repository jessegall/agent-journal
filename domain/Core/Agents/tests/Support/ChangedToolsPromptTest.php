<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Mcp\Tools\ReadToolDescriptionTool;
use Domain\Core\Agents\Support\ChangedToolsPrompt;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChangedToolsPrompt::class)]
final class ChangedToolsPromptTest extends EngineTestCase
{
    public function test_a_tool_shows_its_changes_and_one_whose_changes_are_unknown_only_its_name(): void
    {
        $notice = ChangedToolsPrompt::of([
            'tasks_create' => ['new due (string)'],
            'instructions_create' => [],
        ]);

        $this->assertStringContainsString('new due (string)', $notice);

        $this->assertStringEndsWith(__('agents.prompts.tools_changed_names', [
            'names' => 'instructions_create',
            'tool' => ReadToolDescriptionTool::NAME,
        ]), $notice);
    }

    public function test_the_notice_stays_short_when_much_changed(): void
    {
        $changes = [];

        foreach (range(1, 60) as $number) {
            $changes["tool_number_{$number}"] = [str_repeat('changed ', 30)];
        }

        $notice = ChangedToolsPrompt::of($changes);

        $this->assertStringContainsString('- tool_number_1', $notice);
        $this->assertStringNotContainsString('- tool_number_60', $notice);
        $this->assertLessThan(2500, mb_strlen($notice));
    }
}
