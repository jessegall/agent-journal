<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Books\Mcp\Tools\UpdateBookPageTool;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateBookPageTool::class)]
final class UpdateBookPageToolTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_a_page_that_is_being_written_says_so(): void
    {
        $this->actor();

        $page = $this->page($this->book(), 'Bookings', 'Slots');

        JournalServer::tool(UpdateBookPageTool::class, [
            'page' => $page->id,
            'body' => 'A customer names',
            'status' => 'writing',
        ])->assertHasNoErrors()->assertSee('"status":"writing"')->assertDontSee('A customer');

        $this->assertDatabaseHas('book_pages', [
            'id' => $page->id,
            'body' => 'A customer names',
        ]);
    }
}
