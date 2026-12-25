<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Commands;

use Domain\Books\Commands\MarkBookPageRead\MarkBookPageReadCommand;
use Domain\Books\Commands\UpdateBookPage\UpdateBookPageCommand;
use Domain\Books\Data\UpdateBookPageData;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(MarkBookPageReadCommand::class)]
final class MarkBookPageReadTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_a_reader_has_one_reading_of_a_page_with_the_text_they_saw_last(): void
    {
        $actor = $this->actor();
        $page = $this->page($this->book(), 'Bookings', 'Slots');

        $this->dispatch(new MarkBookPageReadCommand($page->id));
        $this->dispatch(new UpdateBookPageCommand($page->id, UpdateBookPageData::new(body: 'It fits.')));
        $this->dispatch(new MarkBookPageReadCommand($page->id));

        $reading = $page->readings()->sole();

        $this->assertSame($actor->actorId(), $reading->actor_id);
        $this->assertSame('It fits.', $reading->body->get());
        $this->assertSame(2, $reading->text_version);
    }
}
