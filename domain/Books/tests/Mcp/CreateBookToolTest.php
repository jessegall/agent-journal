<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Books\Mcp\Tools\CreateBookPageTool;
use Domain\Books\Mcp\Tools\CreateBookTool;
use Domain\Books\Mcp\Tools\ReadBookTool;
use Domain\Books\Models\Book;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateBookTool::class)]
final class CreateBookToolTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_the_answer_names_each_chapter_so_the_pages_can_follow(): void
    {
        $this->actor();

        $response = JournalServer::tool(CreateBookTool::class, [
            'title' => 'Opening a second shop',
            'summary' => 'What it costs.',
            'type' => 'research',
            'chapters' => ['The question', 'Sources'],
        ])->assertHasNoErrors();

        $book = Book::query()->sole();

        $response->assertSee([
            "\"id\":\"{$book->id}\"",
            "\"id\":\"{$this->chapterId($book, 'The question')}\"",
            "\"id\":\"{$this->chapterId($book, 'Sources')}\"",
        ]);
    }

    /**
     * The number of pages is that of the task the books were made for.
     */
    public function test_an_agent_writes_a_book_of_twenty_pages_one_by_one_and_never_gets_or_sends_a_text_twice(): void
    {
        $this->actor();

        JournalServer::tool(CreateBookTool::class, [
            'title' => 'Manual',
            'summary' => 'All of it.',
            'chapters' => ['One'],
        ]);

        $book = Book::query()->sole();
        $chapterId = $this->chapterId($book, 'One');

        foreach (range(1, 20) as $number) {
            JournalServer::tool(CreateBookPageTool::class, [
                'book' => $book->id,
                'chapter' => $chapterId,
                'title' => "Page {$number}",
                'body' => "Opening of {$number}. Then the rest of {$number}.",
            ])->assertHasNoErrors()->assertDontSee('Opening of');
        }

        JournalServer::tool(ReadBookTool::class, ['book' => $book->id])
            ->assertSee(['"title":"Page 1"', '"title":"Page 20"', '"line":"Opening of 20."'])
            ->assertDontSee('Then the rest');
    }
}
