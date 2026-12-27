<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Mcp\JournalServer;
use App\Mcp\Tools\ReadToolDescriptionTool;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadToolDescriptionTool::class)]
final class ReadToolDescriptionToolTest extends EngineTestCase
{
    public function test_a_tool_is_read_by_the_name_the_journal_or_a_driver_gives_it(): void
    {
        $this->actor();

        foreach (['processes_read', 'mcp__journal__processes_read'] as $name) {
            JournalServer::tool(ReadToolDescriptionTool::class, ['tool' => $name])
                ->assertHasNoErrors()
                ->assertSee(__('core.mcp.tools.read_process.description'))
                ->assertSee(__('core.mcp.tools.read_process.lines.description'));
        }
    }

    public function test_a_name_the_journal_does_not_know_is_refused(): void
    {
        $this->actor();

        JournalServer::tool(ReadToolDescriptionTool::class, ['tool' => 'nothing_read'])
            ->assertHasErrors([__('core.mcp.tools.read_tool_description.unknown', ['tool' => 'nothing_read'])]);
    }
}
