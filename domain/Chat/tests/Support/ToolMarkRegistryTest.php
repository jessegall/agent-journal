<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Enums\Icon;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Support\ToolMarkRegistry;
use Domain\Memory\MemoryDomain;

#[Tests(ToolMarkRegistry::class)]
final class ToolMarkRegistryTest extends EngineTestCase
{
    public function test_a_tool_without_a_mark_shows_as_a_request_named_after_its_subject_with_the_icon_of_its_domain(): void
    {
        $mark = $this->registry()->markOf('mcp__journal__tasks_create')->get();

        $this->assertSame(MarkStep::Request, $mark->step());
        $this->assertSame(__('chat.action_marks.request', ['subject' => 'Task']), $mark->line());
        $this->assertSame(Icon::Todos, $mark->icon());
    }

    public function test_a_tool_of_the_journal_itself_shows_as_a_request_of_the_journal(): void
    {
        $mark = $this->registry()->markOf('mcp__journal__search')->get();

        $this->assertSame(__('chat.action_marks.journal'), $mark->line());
    }

    public function test_a_domain_gives_a_tool_a_mark_of_its_own_and_owns_its_key(): void
    {
        $registry = $this->registry();
        $mark = $registry->markOf('mcp__journal__memories_create')->get();

        $this->assertSame('memory.saved', $mark->key());
        $this->assertSame(MemoryDomain::class, $registry->ownerOfKey('memory.saved')->get());
    }

    public function test_asking_a_question_shows_its_card_and_no_request_line(): void
    {
        $mark = $this->registry()->markOf('mcp__journal__questions_create')->get();

        $this->assertSame(MarkStep::Record, $mark->step());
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
