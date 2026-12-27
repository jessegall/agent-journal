<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Books\Mcp\Tools\MoveBookPageTool;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MoveBookPageTool::class)]
final class MoveBookPageToolTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_a_page_goes_to_another_chapter(): void
    {
        $this->actor();

        $book = $this->book();
        $page = $this->page($book, 'Bookings', 'Board');

        JournalServer::tool(MoveBookPageTool::class, [
            'book' => $book->id,
            'page' => $page->id,
            'chapter' => $this->chapterId($book, 'Workbench'),
        ])->assertHasNoErrors();

        $this->assertSame([
            'Bookings' => [],
            'Workbench' => ['Board'],
        ], $this->contentsOf($book));
    }
}
