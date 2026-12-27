<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Enums\Icon;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Support\ToolMarkRegistry;
use Domain\Memory\MemoryDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolMarkRegistry::class)]
final class ToolMarkRegistryOfDomainsTest extends EngineTestCase
{
    public function test_a_tool_without_a_mark_shows_as_a_request_in_its_own_words_with_the_icon_of_its_domain(): void
    {
        $mark = $this->registry()->markOf('mcp__journal__plans_delete')->get();

        $this->assertSame(MarkStep::Request, $mark->step());
        $this->assertSame('Deleted a plan', $mark->line());
        $this->assertSame(Icon::Flag, $mark->icon());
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

    /**
     * The marks of every tool that runs.
     */
    private function registry(): ToolMarkRegistry
    {
        return $this->app->make(ToolMarkRegistry::class);
    }
}
