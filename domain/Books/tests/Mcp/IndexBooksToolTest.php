<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Books\Mcp\Tools\IndexBooksTool;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(IndexBooksTool::class)]
final class IndexBooksToolTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_each_book_says_how_many_of_its_pages_are_written(): void
    {
        $this->actor();
        $book = $this->book();
        $this->page($book, 'A booking', 'Changes');
        $this->page($book, 'The workbench', 'The board', body: '');

        JournalServer::tool(IndexBooksTool::class)
            ->assertSee(['"title":"Workshop planner"', '"pages":2', '"writtenPages":1', '"total":1']);
    }
}
