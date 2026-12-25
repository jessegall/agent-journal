<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Books\Mcp\Tools\UpdateBookChapterTool;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(UpdateBookChapterTool::class)]
final class UpdateBookChapterToolTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_a_chapter_gets_another_title(): void
    {
        $this->actor();
        $book = $this->book(['A booking']);

        JournalServer::tool(UpdateBookChapterTool::class, [
            'book' => $book->id,
            'chapter' => $this->chapterId($book, 'A booking'),
            'title' => 'Bookings',
        ])->assertHasNoErrors();

        $this->assertSame(['Bookings'], array_keys($this->contentsOf($book)));
    }
}
