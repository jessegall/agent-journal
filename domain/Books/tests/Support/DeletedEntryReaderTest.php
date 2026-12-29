<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Books\Commands\DeleteBookPage\DeleteBookPageCommand;
use Domain\Books\Http\Support\DeletedEntryReader;
use Domain\Books\Models\Book;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(DeletedEntryReader::class)]
final class DeletedEntryReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsBooks;

    public function test_who_deleted_the_entries_is_read_once_for_all_of_them(): void
    {
        $this->actor();

        $book = $this->book(['Bookings']);
        $deleters = [$this->newActor(), $this->newActor(), $this->newActor()];

        foreach ($deleters as $number => $deleter) {
            $page = $this->page($book, 'Bookings', "Part {$number}");

            $this->asActor($deleter, fn () => $this->dispatch(new DeleteBookPageCommand($page->id)));
            $this->travel(1)->minutes();
        }

        $reader = $this->app->make(DeletedEntryReader::class);
        $entries = [];

        $queries = $this->queriesOn('actors', function () use ($reader, $book, &$entries): void {
            $entries = $reader->pageOf(Book::query()->findOrFail($book->id), 1, [])->entries;
        });

        $this->assertCount(1, $queries);
        $this->assertSame(
            array_reverse(array_map(static fn (Actor $deleter): string => $deleter->name(), $deleters)),
            array_column($entries, 'name'),
        );
    }
}
