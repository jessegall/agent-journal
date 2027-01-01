<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use Domain\JournalLinks\Commands\EndGuestLink\EndGuestLinkCommand;
use Domain\JournalLinks\Models\Guest;
use Domain\JournalLinks\Tests\Support\SeedsGuestChats;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndGuestLinkCommand::class)]
final class EndGuestLinkTest extends EngineTestCase
{
    use SeedsGuestChats;

    public function test_ending_a_link_takes_its_guest_out_and_only_once(): void
    {
        $this->startGuestChat();
        $this->inviteGuest();
        $this->take('join', 'first');
        $this->typed('Read while the link stands.');
        $this->assertDatabaseCount('journal_guest_lines', 1);
        $link = DB::table('journal_guest_links')->sole()->id;

        $this->assertTrue($this->dispatch(new EndGuestLinkCommand($link)));
        $this->assertFalse($this->dispatch(new EndGuestLinkCommand($link)));

        $this->assertNotNull(DB::table('journal_guest_links')->sole()->ended_at);
        $this->assertDatabaseCount('journal_guest_lines', 0);
        $this->assertDatabaseMissing('inbox_members', ['actor_id' => Guest::query()->sole()->actor_id]);
    }
}
