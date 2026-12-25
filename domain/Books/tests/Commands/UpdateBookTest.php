<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Commands;

use Domain\Books\Commands\UpdateBook\UpdateBookCommand;
use Domain\Books\Data\UpdateBookData;
use Domain\Books\Events\BookUpdated;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UpdateBookCommand::class)]
final class UpdateBookTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_only_what_is_given_changes(): void
    {
        $this->actor();
        $book = $this->book();
        $this->recordEvents();

        $updated = $this->dispatch(new UpdateBookCommand($book->id, UpdateBookData::new(title: 'The planner')));

        $this->assertSame('The planner', $updated->title);
        $this->assertSame('How the shop plans its repairs.', $updated->summary->get());
        $this->assertRaised(BookUpdated::class);
    }
}
