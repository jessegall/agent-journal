<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Engine\Drivers\Contracts\ToolIndex;
use Domain\Chat\Support\ToolLabelReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolLabelReader::class)]
final class ToolLabelReaderTest extends EngineTestCase
{
    public function test_every_journal_tool_has_words_of_its_own(): void
    {
        $labels = $this->domain(ToolLabelReader::class);
        $unnamed = [];

        foreach ($this->app->make(ToolIndex::class)->names() as $name) {
            if ($labels->labelOf("mcp__journal__{$name}") === __('chat.tool_label.journal')) {
                $unnamed[] = $name;
            }
        }

        $this->assertSame([], $unnamed, 'Give these tools a #[UseWords] text.');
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

        $messages = '[{"record":"inbox:1","messages":4},{"record":"inbox:2","messages":5}]';

        $this->assertStringStartsWith('9', $labels->summaryOf('mcp__journal__search', $messages)->get());
        $this->assertStringStartsWith('0', $labels->summaryOf('mcp__journal__search', 'No such thing')->get());
        $this->assertTrue($labels->summaryOf('mcp__journal__tasks_create', '{}')->isEmpty());
        $this->assertTrue($labels->summaryOf('Bash', 'done')->isEmpty());
    }
}
