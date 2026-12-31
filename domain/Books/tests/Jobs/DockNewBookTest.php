<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Jobs;

use App\Engine\Records\RecordReference;
use Domain\Books\Commands\UpdateBookPage\UpdateBookPageCommand;
use Domain\Books\Data\UpdateBookPageData;
use Domain\Books\Jobs\DockNewBook;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookPage;
use Domain\Books\Tests\Support\SeedsBooks;
use Domain\Chat\Commands\UndockItem\UndockItemCommand;
use Domain\Chat\Data\UndockItemData;
use Domain\Chat\Models\DockItem;
use Domain\Core\Agents\Tests\Support\SeedsAgentLines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DockNewBook::class)]
final class DockNewBookTest extends EngineTestCase
{
    use SeedsAgentLines;
    use SeedsBooks;

    public function test_a_book_is_docked_with_its_first_written_page_and_a_closed_card_stays_closed(): void
    {
        [$chatId, $agent] = $this->agentTwoDownFromAChat();

        $book = $this->asActor($agent, fn (): Book => $this->book(['Bookings']));

        $this->assertSame([], $this->dockedIn($chatId));

        $this->asActor($agent, fn (): BookPage => $this->page($book, 'Bookings', 'Opening hours'));

        $this->assertSame([RecordReference::to(Book::class, $book->id)->toText()], $this->dockedIn($chatId));

        $item = DockItem::query()->openIn($chatId)->sole();

        $this->dispatch(new UndockItemCommand($chatId, $item->id, UndockItemData::new()));

        $this->asActor($agent, fn (): BookPage => $this->page($book, 'Bookings', 'Holidays'));

        $this->assertSame([], $this->dockedIn($chatId));
    }

    public function test_a_planned_page_that_gets_its_text_docks_the_book(): void
    {
        [$chatId, $agent] = $this->agentTwoDownFromAChat();

        $book = $this->asActor($agent, fn (): Book => $this->book(['Bookings']));
        $planned = $this->asActor($agent, fn (): BookPage => $this->page($book, 'Bookings', 'Opening hours', ''));

        $this->assertSame([], $this->dockedIn($chatId));

        $data = UpdateBookPageData::new(body: 'Open from nine.', textVersion: $planned->text_version);

        $this->asActor($agent, fn () => $this->dispatch(new UpdateBookPageCommand($planned->id, $data)));

        $this->assertSame([RecordReference::to(Book::class, $book->id)->toText()], $this->dockedIn($chatId));
    }

    /**
     * The records on the open cards of the chat.
     *
     * @return list<string>
     */
    private function dockedIn(string $chatId): array
    {
        return DockItem::query()->openIn($chatId)->pluck('record')->all();
    }
}
