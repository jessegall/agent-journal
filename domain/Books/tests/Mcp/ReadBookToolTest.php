<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Books\Mcp\Tools\ReadBookTool;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadBookTool::class)]
final class ReadBookToolTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_the_contents_come_without_a_text(): void
    {
        $this->actor();

        $book = $this->book();
        $page = $this->page($book, 'Bookings', 'Slots', "A customer names a day. More.\n\n## Minutes");

        JournalServer::tool(ReadBookTool::class, ['book' => $book->id])
            ->assertSee([
                '"title":"Bookings"',
                "\"id\":\"{$page->id}\"",
                '"line":"A customer names a day."',
                '"status":"written"',
            ])
            ->assertDontSee('Minutes');
    }
}
