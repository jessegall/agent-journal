<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Help\HelpLibrary;
use App\Mcp\JournalServer;
use App\Mcp\Tools\ReadHelpTool;
use App\Mcp\Tools\SearchTool;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadHelpTool::class)]
final class ReadHelpToolTest extends EngineTestCase
{
    public function test_an_agent_finds_a_page_with_search_and_reads_the_same_text_its_user_sees(): void
    {
        $this->actor();

        $page = $this->app->make(HelpLibrary::class)->pageOf('automation/checks')->get();

        JournalServer::tool(SearchTool::class, [
            'words' => 'checks',
            'type' => 'help',
        ])->assertSee('help:automation/checks');

        JournalServer::tool(ReadHelpTool::class, ['page' => 'help:automation/checks'])->assertSee($page->text);
        JournalServer::tool(ReadHelpTool::class, ['page' => 'automation/checks'])->assertSee($page->text);
    }

    public function test_a_page_that_is_not_there_names_those_that_are(): void
    {
        $this->actor();

        JournalServer::tool(ReadHelpTool::class, ['page' => 'automation/nothing'])
            ->assertHasErrors(['automation/checks', 'guide/overview']);
    }
}
