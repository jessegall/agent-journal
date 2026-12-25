<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Books\Commands\CreateBookChapter\CreateBookChapterCommand;
use Domain\Books\Data\BookChapterData;
use Domain\Books\Events\BookChapterCreated;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateBookChapterCommand::class)]
final class CreateBookChapterTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_a_chapter_comes_at_the_end_or_after_the_one_that_is_named(): void
    {
        $this->actor();
        $book = $this->book();
        $this->recordEvents();

        $this->dispatch(new CreateBookChapterCommand($book->id, BookChapterData::new('Costs')));
        $this->dispatch(new CreateBookChapterCommand(
            $book->id,
            BookChapterData::new('Messages'),
            new Some($this->chapterId($book, 'A booking')),
        ));

        $this->assertSame(['A booking', 'Messages', 'The workbench', 'Costs'], array_keys($this->contentsOf($book)));
        $this->assertRaised(BookChapterCreated::class);
    }
}
