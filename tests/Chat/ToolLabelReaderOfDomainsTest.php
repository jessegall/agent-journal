<?php

declare(strict_types=1);

namespace Tests\Chat;

use Domain\Chat\Support\ToolLabelReader;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolLabelReader::class)]
final class ToolLabelReaderOfDomainsTest extends EngineTestCase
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

    #[TestWith(['tasks_index', 'Listed tasks'])]
    #[TestWith(['message_reactions_add', 'Reacted to a message'])]
    #[TestWith(['plans_remove_task', 'Removed a task from a plan'])]
    #[TestWith(['inboxes_add_member', 'Added a member to an inbox'])]
    #[TestWith(['code-commandments_check', 'Used Code Commandments Check'])]
    public function test_a_journal_tool_reads_as_what_it_did(string $tool, string $words): void
    {
        $this->assertSame($words, $this->domain(ToolLabelReader::class)->labelOf("mcp__journal__{$tool}"));
    }
}
