<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Books\Mcp\Tools\CreateBookChapterTool;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(CreateBookChapterTool::class)]
final class CreateBookChapterToolTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_a_chapter_is_added_after_the_named_one(): void
    {
        $this->actor();
        $book = $this->book();

        JournalServer::tool(CreateBookChapterTool::class, [
            'book' => $book->id,
            'title' => 'Messages',
            'previous' => $this->chapterId($book, 'A booking'),
        ])->assertHasNoErrors()->assertSee("\"id\":\"{$this->chapterId($book, 'Messages')}\"");

        $this->assertSame(['A booking', 'Messages', 'The workbench'], array_keys($this->contentsOf($book)));
    }
}
