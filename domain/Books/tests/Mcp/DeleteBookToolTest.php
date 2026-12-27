<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Books\Mcp\Tools\DeleteBookTool;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteBookTool::class)]
final class DeleteBookToolTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_the_book_is_gone(): void
    {
        $this->actor();

        JournalServer::tool(DeleteBookTool::class, ['book' => $this->book()->id])->assertHasNoErrors();

        $this->assertDatabaseCount('books', 0);
    }
}
