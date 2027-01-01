<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\JournalLinks\Support\GuestLinkListener;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GuestLinkListener::class)]
final class GuestLinkListenerTest extends EngineTestCase
{
    use SeedsGuestChats;

    public function test_a_link_ends_once_its_guest_is_taken_out_of_the_chat(): void
    {
        $this->startGuestChat();
        $this->inviteGuest();
        $this->take('join', 'first');
        $this->assertNull(DB::table('journal_guest_links')->sole()->ended_at);

        $guest = DB::table('journal_guests')->sole()->actor_id;
        $this->current()->actAs($this->host);
        $this->domain(InboxesApi::class)->removeMember($this->inboxId, $guest);

        $this->assertNotNull(DB::table('journal_guest_links')->sole()->ended_at);
    }

    public function test_the_links_of_an_inviter_who_left_end(): void
    {
        $this->startGuestChat();
        $this->inviteGuest();

        $this->current()->actAs($this->host);
        $this->domain(InboxesApi::class)->removeMember($this->inboxId, $this->host->actorId());

        $this->assertNotNull(DB::table('journal_guest_links')->sole()->ended_at);
    }
}
