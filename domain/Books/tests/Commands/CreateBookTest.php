<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Commands;

use App\Engine\Records\Events\RecordTransferred;
use Domain\Books\Commands\CreateBook\CreateBookCommand;
use Domain\Books\Data\CreateBookData;
use Domain\Books\Enums\BookType;
use Domain\Books\Events\BookCreated;
use Domain\Books\Exceptions\BookRefused;
use Domain\Books\Models\Book;
use Domain\Books\Tests\Support\SeedsBooks;
use Illuminate\Support\Str;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateBookCommand::class)]
final class CreateBookTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_a_book_starts_with_the_chapters_that_are_named(): void
    {
        $this->actor();

        $this->recordEvents();

        $this->assertSame([
            'Bookings' => [],
            'Workbench' => [],
        ], $this->contentsOf($this->book()));

        $this->assertRaised(BookCreated::class);
    }

    public function test_a_type_gives_the_chapters_when_none_are_named(): void
    {
        $this->actor();

        $created = $this->dispatch(new CreateBookCommand(CreateBookData::new('Shop', type: BookType::Research)));

        $chapters = $this->contentsOf(Book::query()->findOrFail($created->id));

        $this->assertSame(BookType::Research->chapterTitles(), array_keys($chapters));
    }

    public function test_an_empty_book_starts_with_one_planned_page_of_its_name(): void
    {
        $this->actor();

        $created = $this->dispatch(new CreateBookCommand(CreateBookData::new('Opening hours')));

        $this->assertSame(
            ['Opening hours' => ['Opening hours']],
            $this->contentsOf(Book::query()->findOrFail($created->id)),
        );

        $this->assertDatabaseHas('book_pages', [
            'title' => 'Opening hours',
            'status' => 'planned',
        ]);

        $this->assertDatabaseCount('book_page_revisions', 0);
    }

    public function test_a_project_that_does_not_exist_is_refused(): void
    {
        $this->actor();

        $this->expectException(BookRefused::class);

        $this->dispatch(new CreateBookCommand(CreateBookData::new('Shop', project: 'Nowhere')));
    }

    public function test_a_book_that_cannot_be_handed_to_its_writer_is_not_made(): void
    {
        $this->actor();

        $writerId = (string) Str::ulid();

        $this->assertThrows(
            fn () => $this->dispatch(new CreateBookCommand(CreateBookData::new('Shop', writer: $writerId))),
        );

        $this->assertDatabaseCount('books', 0);
    }

    public function test_a_book_written_by_another_goes_to_them(): void
    {
        $this->actor();

        $this->recordEvents();

        $writerId = $this->newActor()->actorId();
        $created = $this->dispatch(new CreateBookCommand(CreateBookData::new('Shop', writer: $writerId)));

        $this->assertSame($writerId, Book::query()->findOrFail($created->id)->actor_id);
        $this->assertRaised(RecordTransferred::class);
    }
}
