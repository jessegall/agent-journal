<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Commands;

use App\Engine\Domains\Exceptions\WrittenTextRefused;
use Domain\Books\Commands\MarkBookPageRead\MarkBookPageReadCommand;
use Domain\Books\Commands\UpdateBookPage\UpdateBookPageCommand;
use Domain\Books\Data\UpdateBookPageData;
use Domain\Books\Enums\BookPageStatus;
use Domain\Books\Events\BookPageUpdated;
use Domain\Books\Models\BookPage;
use Domain\Books\Models\BookPageReading;
use Domain\Books\Resources\BookPageResource;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UpdateBookPageCommand::class)]
final class UpdateBookPageTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_one_page_changes_and_keeps_the_text_it_had_as_a_revision(): void
    {
        $this->actor();

        $book = $this->book();
        $page = $this->page($book, 'Bookings', 'Slots');
        $other = $this->page($book, 'Bookings', 'Changes');

        $this->recordEvents();

        $this->asActor($this->newActor(), fn () => $this->write($page, UpdateBookPageData::new(body: 'Now it fits.')));

        $this->assertDatabaseHas('book_page_revisions', [
            'page_id' => $page->id,
            'number' => 1,
            'body' => self::TEXT,
        ]);

        $this->assertDatabaseHas('book_page_revisions', [
            'page_id' => $page->id,
            'number' => 2,
            'body' => 'Now it fits.',
        ]);

        $this->assertDatabaseHas('book_pages', [
            'id' => $other->id,
            'body' => self::TEXT,
            'text_version' => 1,
        ]);

        $this->assertRaised(BookPageUpdated::class);
    }

    public function test_who_wrote_the_text_has_read_it_and_another_reader_has_not(): void
    {
        $reader = $this->actor();
        $page = $this->page($this->book(), 'Bookings', 'Slots');

        $this->dispatch(new MarkBookPageReadCommand($page->id));

        $writer = $this->newActor();

        $this->asActor($writer, fn () => $this->write($page, UpdateBookPageData::new(body: 'Now it fits.')));

        $readTexts = $page->readings()->get()->mapWithKeys(
            static fn (BookPageReading $reading): array => [$reading->actor_id => $reading->body->get()],
        );

        $this->assertEquals(
            [$reader->actorId() => self::TEXT, $writer->actorId() => 'Now it fits.'],
            $readTexts->all(),
        );
    }

    public function test_a_page_is_being_written_until_its_writer_says_it_is_done(): void
    {
        $this->actor();

        $page = $this->page($this->book(), 'Bookings', 'Slots');

        $writing = $this->write($page, UpdateBookPageData::new(body: 'It fits', status: BookPageStatus::Writing));
        $renamed = $this->write($page, UpdateBookPageData::new(title: 'Free slots'));
        $done = $this->write($page, UpdateBookPageData::new(body: 'It fits.'));

        $this->assertSame(BookPageStatus::Writing, $writing->status);
        $this->assertSame(BookPageStatus::Writing, $renamed->status);
        $this->assertSame(BookPageStatus::Written, $done->status);
    }

    public function test_a_text_written_on_an_older_version_is_refused(): void
    {
        $this->actor();

        $page = $this->page($this->book(), 'Bookings', 'Slots');

        $this->write($page, UpdateBookPageData::new(body: 'Theirs.'));

        $this->expectException(WrittenTextRefused::class);

        $this->write($page, UpdateBookPageData::new(body: 'Mine.', textVersion: $page->text_version));
    }

    /**
     * The page after the change.
     */
    private function write(BookPage $page, UpdateBookPageData $data): BookPageResource
    {
        return $this->dispatch(new UpdateBookPageCommand($page->id, $data));
    }
}
