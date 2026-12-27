<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Policies;

use App\Mcp\CommandTool;
use Domain\Books\Mcp\Tools\CreateBookChapterTool;
use Domain\Books\Mcp\Tools\CreateBookPageTool;
use Domain\Books\Mcp\Tools\DeleteBookChapterTool;
use Domain\Books\Mcp\Tools\DeleteBookTool;
use Domain\Books\Mcp\Tools\MoveBookChapterTool;
use Domain\Books\Mcp\Tools\MoveBookPageTool;
use Domain\Books\Mcp\Tools\UpdateBookChapterTool;
use Domain\Books\Mcp\Tools\UpdateBookTool;
use Domain\Books\Policies\BookPolicy;
use Domain\Books\Tests\Support\SeedsBooks;
use Domain\Core\Agents\Tests\Support\AssertsRecordOwners;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BookPolicy::class)]
final class BookPolicyTest extends EngineTestCase
{
    use AssertsRecordOwners;
    use SeedsBooks;

    public function test_a_book_with_its_chapters_is_changed_by_its_owners_and_the_agents_below_them(): void
    {
        $this->assertPassedDown(
            UpdateBookTool::class,
            fn (): array => Arr::only($this->newBook(), ['book', 'title']),
        );
    }

    /**
     * @param  class-string<CommandTool>  $tool
     * @param  list<string>  $taken  the arguments the tool takes
     */
    #[TestWith([DeleteBookTool::class, ['book']])]
    #[TestWith([CreateBookChapterTool::class, ['book', 'title']])]
    #[TestWith([UpdateBookChapterTool::class, ['book', 'chapter', 'title']])]
    #[TestWith([MoveBookChapterTool::class, ['book', 'chapter']])]
    #[TestWith([DeleteBookChapterTool::class, ['book', 'chapter']])]
    #[TestWith([CreateBookPageTool::class, ['book', 'chapter', 'title']])]
    #[TestWith([MoveBookPageTool::class, ['book', 'page', 'chapter']])]
    public function test_every_tool_on_a_book_refuses_an_agent_that_did_not_write_it(string $tool, array $taken): void
    {
        $this->assertRefusesStrangers($tool, fn (): array => Arr::only($this->newBook(), $taken));
    }

    /**
     * A book of who acts with a page in its first chapter, its empty last chapter, and words for a change of it.
     *
     * @return array<string, string>
     */
    private function newBook(): array
    {
        $book = $this->book();
        $page = $this->page($book, 'Bookings', 'Who comes');

        return [
            'book' => $book->id,
            'chapter' => $this->chapterId($book, 'Workbench'),
            'page' => $page->id,
            'title' => 'Tools',
        ];
    }
}
