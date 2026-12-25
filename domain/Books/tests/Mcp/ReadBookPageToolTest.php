<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Books\Commands\ReadBookPage\ReadBookPageCommand;
use Domain\Books\Commands\UpdateBookPage\UpdateBookPageCommand;
use Domain\Books\Data\UpdateBookPageData;
use Domain\Books\Exceptions\BookRefused;
use Domain\Books\Mcp\Tools\ReadBookPageTool;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(ReadBookPageTool::class)]
#[CommandTest(ReadBookPageCommand::class)]
final class ReadBookPageToolTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_one_page_is_read_with_where_it_stands(): void
    {
        $this->actor();
        $book = $this->book();
        $page = $this->page($book, 'A booking', 'When a slot is free');
        $this->page($book, 'A booking', 'Changes', 'Another text.');

        JournalServer::tool(ReadBookPageTool::class, ['page' => $page->id])
            ->assertSee(['"chapter":"A booking"', '"body":"It fits, or not."', '"revision":1'])
            ->assertDontSee('Another text.');
    }

    public function test_the_revisions_are_listed_and_an_earlier_one_is_read(): void
    {
        $this->actor();
        $page = $this->page($this->book(), 'A booking', 'When a slot is free');
        $write = new UpdateBookPageCommand($page->id, UpdateBookPageData::new(body: 'Now it fits.'));

        $this->asActor($this->newActor(), fn () => $this->dispatch($write));

        $read = static fn (array $arguments) => JournalServer::tool(ReadBookPageTool::class, ['page' => $page->id, ...$arguments]);

        $read(['scope' => 'revisions'])->assertSee(['"revision":2', '"revision":1', '"savedAt"'])->assertDontSee('fits');
        $read(['revision' => 1])->assertSee('It fits, or not.');
        $read(['revision' => 9])->assertHasErrors([BookRefused::revisionMissing($page->title, 9)->getMessage()]);
    }
}
