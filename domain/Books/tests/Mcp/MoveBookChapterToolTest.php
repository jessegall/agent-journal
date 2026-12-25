<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Books\Mcp\Tools\MoveBookChapterTool;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(MoveBookChapterTool::class)]
final class MoveBookChapterToolTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_a_chapter_without_a_named_one_comes_first(): void
    {
        $this->actor();
        $book = $this->book();

        JournalServer::tool(MoveBookChapterTool::class, [
            'book' => $book->id,
            'chapter' => $this->chapterId($book, 'The workbench'),
        ])->assertHasNoErrors();

        $this->assertSame(['The workbench', 'A booking'], array_keys($this->contentsOf($book)));
    }
}
