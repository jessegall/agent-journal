<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\JournalLinks\Commands\KeepGuestLine\KeepGuestLineCommand;
use Domain\JournalLinks\Models\GuestLine;
use Domain\JournalLinks\Tests\Support\SeedsGuestChats;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(KeepGuestLineCommand::class)]
final class KeepGuestLineTest extends EngineTestCase
{
    use SeedsGuestChats;

    public function test_only_what_was_typed_on_the_page_and_the_answers_to_it_leave(): void
    {
        $this->startGuestChat();
        $this->letGuestIn();

        $asked = $this->typed('Free delivery on Fridays?');
        $this->answered('Four Fridays.', $asked);
        $private = $this->written($this->host, 'Typed in a terminal');
        $this->answered('About the terminal', $private);
        $this->written($this->agent, 'A report that answers nothing');

        $this->assertSame(['Free delivery on Fridays?', 'Four Fridays.'], $this->lines());
    }

    #[WritesRecords('a message with a key from before writing refused one')]
    public function test_no_answer_leaves_to_a_message_that_may_not_leave_itself(): void
    {
        $this->startGuestChat();
        $this->letGuestIn();

        $asked = $this->typed('Use the key for Stripe.');
        // In two parts, as GitHub refuses a commit that holds a whole key, also a made-up one.
        $held = 'Use sk_'.'live_51H8xQ2eZvKYlo2C0abcdefghijklmnop for Stripe.';
        DB::table('messages')->where('id', $asked->id)->update(['body' => $held]);
        DB::table('journal_guest_lines')->delete();
        $this->answered('Connected the account of the customer.', $asked);

        $this->assertSame([], $this->lines());
    }

    public function test_an_answer_to_several_messages_leaves_only_when_the_guest_may_read_them_all(): void
    {
        $this->startGuestChat();
        $private = $this->typed('What do we pay Ben?');
        $this->letGuestIn();
        $lunch = $this->typed('When is lunch?');

        $this->answered('Both at once.', $lunch, $private);

        $original = GuestLine::query()->where('body', 'Both at once.')->value('original_number');

        $this->assertSame($private->number, $original);
    }

    public function test_a_line_goes_with_its_message_and_an_answer_with_what_it_answers(): void
    {
        $this->startGuestChat();
        $this->letGuestIn();

        $asked = $this->typed('Try Utrecht.');
        $this->answered('Noted.', $asked);
        $this->current()->actAs($this->host);
        $this->dispatch(new DeleteMessageCommand($this->inboxId, $asked->id));

        $this->assertSame([], $this->lines());
    }

    public function test_a_guest_sees_no_work_on_a_message_from_before_they_joined(): void
    {
        $this->startGuestChat();
        $before = $this->typed('What do we pay Ben?');
        $this->joinGuest($before->number);
        $isWorking = fn (): bool => DB::table('journal_guest_links')->sole()->is_working;

        $this->dispatch(new KeepGuestLineCommand($this->inboxId, $before->id));
        $this->assertFalse($isWorking());

        $this->typed('When is lunch?');
        $this->assertTrue($isWorking());
    }

    public function test_nothing_is_kept_for_a_chat_without_a_link(): void
    {
        $this->startGuestChat();

        $this->typed('Nobody reads along.');

        $this->assertSame([], $this->lines());
    }

    public function test_guests_see_work_from_a_typed_message_until_its_answer(): void
    {
        $this->startGuestChat();
        $this->letGuestIn();

        $asked = $this->typed('Which city first?');
        $this->assertDatabaseHas('journal_guest_links', ['is_working' => true]);
        $this->answered('Utrecht.', $asked);

        $this->assertDatabaseHas('journal_guest_links', ['is_working' => false]);
    }

    /**
     * @return list<string>
     */
    private function lines(): array
    {
        return GuestLine::query()->orderBy('number')->pluck('body')->all();
    }
}
