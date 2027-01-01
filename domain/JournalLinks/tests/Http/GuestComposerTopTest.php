<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\JournalLinks\Data\GuestListData;
use Domain\JournalLinks\Http\Extensions\GuestComposerTop;
use Domain\JournalLinks\Tests\Support\SeedsGuestChats;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GuestComposerTop::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class GuestComposerTopTest extends EngineTestCase
{
    use SeedsGuestChats;

    public function test_it_lists_the_guests_who_joined_and_lets_who_may_invite_end_the_visit(): void
    {
        $this->startGuestChat();
        $this->current()->actAs($this->host);

        $this->assertTrue($this->app->make(GuestComposerTop::class)->topOf($this->inboxId)->isEmpty());

        $this->joinGuest();

        $content = $this->app->make(GuestComposerTop::class)->topOf($this->inboxId)->get()->content;

        $this->assertInstanceOf(GuestListData::class, $content);
        $this->assertCount(1, $content->guests);
        $this->assertTrue($content->canEnd);
    }

    public function test_a_message_waits_until_its_writer_saw_who_joined(): void
    {
        $this->startGuestChat();
        $this->current()->actAs($this->host);
        $this->joinGuest();
        $address = route('chats.messages.store', $this->inboxId);

        $this->assertThrows(fn () => $this->post($address, ['body' => 'Hello']), ValidationException::class);
        $this->assertSame(0, DB::table('messages')->count());

        $seen = [DB::table('journal_guest_links')->sole()->id];

        $this->post($address, ['body' => 'Hello', 'seen' => $seen])->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('messages')->count());
    }
}
