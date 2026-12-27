<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Books\Mcp\Tools\UpdateBookTool;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateBookTool::class)]
final class UpdateBookToolTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_the_line_changes_and_the_title_stays(): void
    {
        $this->actor();

        $book = $this->book();

        JournalServer::tool(UpdateBookTool::class, [
            'book' => $book->id,
            'summary' => 'Every repair.',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('books', [
            'title' => 'Planner',
            'summary' => 'Every repair.',
        ]);
    }
}
