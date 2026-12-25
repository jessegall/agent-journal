<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Mcp;

use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use App\Mcp\JournalServer;
use Domain\Books\Commands\ReadBook\ReadBookCommand;
use Domain\Books\Mcp\Tools\ReadBookTool;
use Domain\Books\Tests\Support\SeedsBooks;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(ReadBookTool::class)]
#[CommandTest(ReadBookCommand::class)]
final class ReadBookToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsBooks;

    public function test_the_contents_come_without_a_text_and_link_the_book_to_the_agent(): void
    {
        $this->actor();
        $agent = $this->agentActor();
        $book = $this->book();
        $page = $this->page($book, 'A booking', 'When a slot is free', "A customer names a day. More.\n\n## Minutes");

        $this->asActor($agent, fn () => JournalServer::tool(ReadBookTool::class, ['book' => $book->id]))
            ->assertSee(['"title":"A booking"', "\"id\":\"{$page->id}\"", '"line":"A customer names a day"', '"status":"written"'])
            ->assertDontSee('Minutes');

        $reader = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($agent->actorId()))->sole();
        $links = $this->domain(LinkReader::class);

        $this->assertTrue($links->isLinked(new RecordReference('agent', $reader->id), RecordReference::of($book)));
    }
}
