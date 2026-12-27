<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Http\Filters\SystemLogFilter;
use App\Mcp\JournalServer;
use App\Mcp\Tools\IndexSystemLogTool;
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
}
