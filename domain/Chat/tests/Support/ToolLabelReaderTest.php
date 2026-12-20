<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use Domain\Chat\Support\ToolLabelReader;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ToolLabelReader::class)]
final class ToolLabelReaderTest extends EngineTestCase
{
    #[TestWith(['Bash', 'Ran'])]
    #[TestWith(['apply_patch', 'Changed'])]
    #[TestWith(['Frobnicate', 'Frobnicate'])]
    #[TestWith(['mcp__journal__tasks_update', 'Updated'])]
    #[TestWith(['mcp__journal__memories_create', 'Created'])]
    public function test_a_tool_is_named_by_whoever_owns_it_or_else_by_its_name(string $tool, string $word): void
    {
        $this->assertStringContainsString($word, $this->domain(ToolLabelReader::class)->labelOf($tool));
    }

    public function test_a_journal_tool_that_declares_a_label_is_named_by_it(): void
    {
        $label = $this->domain(ToolLabelReader::class)->labelOf('mcp__journal__search');

        $this->assertSame(__('chat.tool_label.search'), $label);
    }

    public function test_a_tool_gives_a_summary_only_when_it_has_one(): void
    {
        $labels = $this->domain(ToolLabelReader::class);

        $this->assertStringStartsWith(
            '2',
            $labels->summaryOf('mcp__journal__search', '[{"record":"task:1"},{"record":"doc:2"}]')->get(),
        );

        $this->assertStringStartsWith('0', $labels->summaryOf('mcp__journal__search', 'No such thing')->get());
        $this->assertTrue($labels->summaryOf('mcp__journal__tasks_create', '{}')->isEmpty());
        $this->assertTrue($labels->summaryOf('Bash', 'done')->isEmpty());
    }
}
