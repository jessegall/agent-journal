<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Policies;

use App\Mcp\CommandTool;
use Domain\Books\Mcp\Tools\DeleteBookPageTool;
use Domain\Books\Mcp\Tools\UpdateBookPageTool;
use Domain\Books\Models\BookPage;
use Domain\Books\Policies\BookPagePolicy;
use Domain\Books\Tests\Support\SeedsBooks;
use Domain\Core\Agents\Tests\Support\AssertsRecordOwners;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(BookPagePolicy::class)]
final class BookPagePolicyTest extends EngineTestCase
{
    use AssertsRecordOwners;
    use SeedsBooks;

    /**
     * @param  class-string<CommandTool>  $tool
     * @param  list<string>  $taken  the arguments the tool takes
     */
    #[TestWith([UpdateBookPageTool::class, ['page', 'body']])]
    #[TestWith([DeleteBookPageTool::class, ['page']])]
    public function test_a_page_is_changed_by_the_owners_of_its_book_alone(string $tool, array $taken): void
    {
        $this->assertOnlyForOwners($tool, fn (): array => Arr::only($this->newPage(), $taken));
    }

    public function test_a_refusal_names_the_book_as_that_is_what_can_be_handed_over(): void
    {
        $this->actor();

        $book = $this->asActor($this->agentActor(), fn () => $this->book());
        $page = $this->page($book, 'Bookings', 'Who comes');

        $this->useToolOf(DeleteBookPageTool::class, $this->agentActor(), ['page' => $page->id])
            ->assertHasErrors(["book:{$book->id}"]);

        $this->assertTrue(BookPage::query()->whereKey($page->id)->exists());
    }

    /**
     * A page in a book of who acts, and words for a change of it.
     *
     * @return array<string, string>
     */
    private function newPage(): array
    {
        return [
            'page' => $this->page($this->book(), 'Bookings', 'Who comes')->id,
            'body' => 'The first ones come at eight.',
        ];
    }
}
