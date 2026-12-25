<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Books\Commands\MoveBookChapter\MoveBookChapterCommand;
use Domain\Books\Events\BookChapterMoved;
use Domain\Books\Models\Book;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(MoveBookChapterCommand::class)]
final class MoveBookChapterTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_a_chapter_goes_after_the_other_one_or_before_all_others(): void
    {
        $this->actor();

        $book = $this->book(['One', 'Two', 'Three']);

        $this->recordEvents();

        $this->move($book, 'One', new Some('Three'));
        $this->assertSame(['Two', 'Three', 'One'], array_keys($this->contentsOf($book)));

        $this->move($book, 'Three', new None());
        $this->assertSame(['Three', 'Two', 'One'], array_keys($this->contentsOf($book)));

        $this->move($book, 'Two', new Some('Three'));

        $this->assertSame(['Three', 'Two', 'One'], array_keys($this->contentsOf($book)));

        $this->assertRaised(BookChapterMoved::class);
    }

    /**
     * Moves the chapter after the other one.
     *
     * @param  Book  $book
     * @param  string  $title
     * @param  Option<string>  $previous
     */
    private function move(Book $book, string $title, Option $previous): void
    {
        $previousId = $previous->map(fn (string $other): string => $this->chapterId($book, $other));

        $this->dispatch(new MoveBookChapterCommand($book->id, $this->chapterId($book, $title), $previousId));
    }
}
