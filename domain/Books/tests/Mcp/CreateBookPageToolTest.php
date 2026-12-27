<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Books\Mcp\Tools\CreateBookPageTool;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateBookPageTool::class)]
final class CreateBookPageToolTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_the_answer_says_which_page_it_is_and_how_far_and_leaves_the_text_out(): void
    {
        $this->actor();

        $book = $this->book();

        JournalServer::tool(CreateBookPageTool::class, [
            'book' => $book->id,
            'chapter' => $this->chapterId($book, 'Bookings'),
            'title' => 'Changes',
            'body' => 'Riders change their minds.',
        ])
            ->assertHasNoErrors()
            ->assertSee(['"id":', '"status":"written"', '"revision":1'])
            ->assertDontSee('Riders');
    }
}
