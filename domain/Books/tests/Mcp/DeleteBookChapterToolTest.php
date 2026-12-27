<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Books\Mcp\Tools\DeleteBookChapterTool;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteBookChapterTool::class)]
final class DeleteBookChapterToolTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_a_chapter_of_another_book_is_not_found(): void
    {
        $this->actor();

        $book = $this->book();
        $chapter = ['chapter' => $this->chapterId($book, 'Bookings')];

        JournalServer::tool(DeleteBookChapterTool::class, [
            'book' => $this->book()->id,
            ...$chapter,
        ])->assertHasErrors();

        JournalServer::tool(DeleteBookChapterTool::class, [
            'book' => $book->id,
            ...$chapter,
        ])->assertHasNoErrors();

        $this->assertSame(['Workbench'], array_keys($this->contentsOf($book)));
    }
}
