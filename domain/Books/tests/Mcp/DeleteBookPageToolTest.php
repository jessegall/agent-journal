<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Books\Mcp\Tools\DeleteBookPageTool;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteBookPageTool::class)]
final class DeleteBookPageToolTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_the_page_is_gone(): void
    {
        $this->actor();

        $page = $this->page($this->book(), 'Bookings', 'Changes');

        JournalServer::tool(DeleteBookPageTool::class, ['page' => $page->id])->assertHasNoErrors();

        $this->assertSame([], $page->book->allPages()->all());
    }
}
