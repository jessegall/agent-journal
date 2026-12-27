<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Policies;

use Domain\Books\Mcp\Tools\DeleteBookPageTool;
use Domain\Books\Mcp\Tools\UpdateBookPageTool;
use Domain\Books\Models\BookPage;
use Domain\Books\Policies\BookPagePolicy;
use Domain\Books\Tests\Support\SeedsBooks;
use Domain\Core\Agents\Tests\Support\AssertsRecordOwners;
use Illuminate\Support\Arr;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BookPagePolicy::class)]
final class BookPagePolicyTest extends EngineTestCase
{
    use AssertsRecordOwners;
    use SeedsBooks;

    public function test_a_page_is_changed_by_the_owners_of_its_book_alone(): void
    {
        $this->assertPassedDown(UpdateBookPageTool::class, $this->newPage(...));
    }

    public function test_an_agent_deletes_no_page_in_a_book_of_another(): void
    {
        $this->assertRefusesStrangers(DeleteBookPageTool::class, fn (): array => Arr::only($this->newPage(), ['page']));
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
