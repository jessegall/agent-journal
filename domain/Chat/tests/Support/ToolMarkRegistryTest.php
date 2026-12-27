<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Support\ToolMarkRegistry;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolMarkRegistry::class)]
final class ToolMarkRegistryTest extends EngineTestCase
{
    public function test_a_tool_of_the_journal_itself_shows_as_a_request_of_the_journal(): void
    {
        $mark = $this->registry()->markOf('mcp__journal__search')->get();

        $this->assertSame(__('chat.action_marks.journal'), $mark->line());
    }

    public function test_starting_a_process_shows_its_process_and_an_unknown_tool_has_no_mark(): void
    {
        $registry = $this->registry();

        $this->assertSame(MarkStep::Process, $registry->markOf('mcp__journal__processes_start')->get()->step());
        $this->assertTrue($registry->markOf('mcp__journal__no_such_tool')->isEmpty());
        $this->assertTrue($registry->markOf('Read')->isEmpty());
    }

    /**
     * The marks of every tool that runs.
     */
    private function registry(): ToolMarkRegistry
    {
        return $this->app->make(ToolMarkRegistry::class);
    }
}
