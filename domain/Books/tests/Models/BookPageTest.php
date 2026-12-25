<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Commands\TransferRecord\TransferRecordCommand;
use App\Engine\Records\Exceptions\ShareRefused;
use App\Mcp\JournalServer;
use App\Mcp\Tools\SearchTool;
use App\Mcp\Tools\ShareRecordTool;
use Domain\Books\Models\BookPage;
use Domain\Books\Tests\Support\SeedsBooks;
use Domain\Comments\Mcp\Tools\CreateCommentTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

/**
 * A page of a book is found, shared and handed over with its book, and takes comments on its words.
 */
#[Tests(BookPage::class)]
final class BookPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsBooks;

    public function test_the_search_of_an_agent_finds_the_pages_of_its_own_books_and_of_those_of_a_user(): void
    {
        $user = $this->actor();
        [$writer, $stranger] = [$this->agentActor(), $this->agentActor()];

        $this->asActor($user, fn () => $this->page($this->book(), 'Bookings', 'Slot of the user'));
        $this->asActor($writer, fn () => $this->page($this->book(), 'Bookings', 'Slot of the writer'));

        $this->assertFinds($writer, ['Slot of the user', 'Slot of the writer']);
        $this->assertFinds($stranger, ['Slot of the user']);
    }

    public function test_a_page_is_shared_with_its_book_and_never_alone(): void
    {
        $this->actor();

        [$writer, $reader] = [$this->agentActor(), $this->agentActor()];
        $page = $this->asActor($writer, fn () => $this->page($this->book(), 'Bookings', 'Slot of the writer'));

        $this->assertFinds($reader, []);

        $this->share($writer, $reader, "book_page:{$page->id}")
            ->assertHasErrors([ShareRefused::insideAnother("book_page:{$page->id}")->getMessage()]);

        $this->share($writer, $reader, "book:{$page->book_id}")->assertHasNoErrors();

        $this->assertFinds($reader, ['Slot of the writer']);
    }

    public function test_the_pages_of_a_book_go_with_it_to_who_goes_on_with_it(): void
    {
        $user = $this->actor();
        [$writer, $next] = [$this->agentActor(), $this->agentActor()];
        $page = $this->asActor($writer, fn () => $this->page($this->book(), 'Bookings', 'Slot of the writer'));

        $this->asActor($user, fn () => $this->dispatch(
            new TransferRecordCommand("book:{$page->book_id}", $next->actorId()),
        ));

        $this->assertFinds($next, ['Slot of the writer']);
        $this->assertSame($next->actorId(), BookPage::query()->findOrFail($page->id)->ownerActorId()->get());
    }

    public function test_a_page_takes_comments_on_its_words_and_on_the_whole_of_it(): void
    {
        $this->actor();

        $page = $this->page($this->book(), 'Bookings', 'Slots', 'It **fits**, or it does not fit.');

        $comment = [
            'record' => "book_page:{$page->id}",
            'text' => 'Which day?',
        ];

        JournalServer::tool(CreateCommentTool::class, [
            ...$comment,
            'quote' => 'It fits',
        ])->assertHasNoErrors();

        JournalServer::tool(CreateCommentTool::class, $comment)->assertHasNoErrors();

        JournalServer::tool(CreateCommentTool::class, [
            ...$comment,
            'quote' => 'fit',
        ])->assertHasErrors([__('comments.refused.quoted_more_than_once', ['count' => 2])]);

        $this->assertDatabaseCount('comments', 2);
    }

    /**
     * What the tool answers when the owner shares the record.
     */
    private function share(Actor $owner, Actor $reader, string $record): TestResponse
    {
        $arguments = [
            'record' => $record,
            'with' => $reader->actorId(),
        ];

        return $this->asActor($owner, static fn () => JournalServer::tool(ShareRecordTool::class, $arguments));
    }

    /**
     * Refuses a search of the agent that finds other pages about a slot than these.
     *
     * @param  Actor  $agent
     * @param  list<string>  $titles
     */
    private function assertFinds(Actor $agent, array $titles): void
    {
        $all = ['Slot of the user', 'Slot of the writer'];

        $this->asActor($agent, static fn () => JournalServer::tool(SearchTool::class, ['words' => 'slot']))
            ->assertHasNoErrors()
            ->assertSee($titles)
            ->assertDontSee(array_values(array_diff($all, $titles)));
    }
}
