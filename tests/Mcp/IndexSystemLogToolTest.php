<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Http\Filters\SystemLogFilter;
use App\Mcp\JournalServer;
use App\Mcp\Tools\IndexSystemLogTool;
use LogicException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsSystemLog;

#[TestSubject(IndexSystemLogTool::class)]
final class IndexSystemLogToolTest extends EngineTestCase
{
    use SeedsSystemLog;

    public function test_an_agent_finds_what_was_logged_by_its_severity_and_its_words(): void
    {
        $this->actingOwner();

        $this->loggedWarning('slow-answer');
        $this->loggedError('broken-answer');
        $this->loggedError('broken-image');

        JournalServer::tool(IndexSystemLogTool::class, [
            'filter' => SystemLogFilter::Errors->value,
            'words' => 'answer',
        ])
            ->assertHasNoErrors()
            ->assertSee('broken-answer')
            ->assertDontSee('slow-answer')
            ->assertDontSee('broken-image');
    }

    public function test_the_list_gives_a_line_on_each_entry_and_never_the_calls_of_an_exception(): void
    {
        $this->actingOwner();

        $this->loggedException(new LogicException('broken-answer '.str_repeat('word ', 200)));

        JournalServer::tool(IndexSystemLogTool::class, [])
            ->assertHasNoErrors()
            ->assertSee('broken-answer')
            ->assertSee('LogicException')
            ->assertDontSee('trace')
            ->assertDontSee(str_repeat('word ', 80));
    }
}
