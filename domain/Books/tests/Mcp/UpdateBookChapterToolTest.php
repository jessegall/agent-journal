<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Books\Mcp\Tools\UpdateBookChapterTool;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateBookChapterTool::class)]
final class UpdateBookChapterToolTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_a_chapter_gets_another_title(): void
    {
        $this->actor();

        $book = $this->book(['Bookings']);

        JournalServer::tool(UpdateBookChapterTool::class, [
            'book' => $book->id,
            'chapter' => $this->chapterId($book, 'Bookings'),
            'title' => 'Orders',
        ])->assertHasNoErrors();

        $this->assertSame(['Orders'], array_keys($this->contentsOf($book)));
    }
}
