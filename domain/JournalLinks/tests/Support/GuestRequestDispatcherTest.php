<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use Domain\JournalLinks\Support\GuestRequestDispatcher;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GuestRequestDispatcher::class)]
final class GuestRequestDispatcherTest extends EngineTestCase
{
    use SeedsGuestChats;

    public function test_a_round_takes_what_waits_and_ends_what_is_over(): void
    {
        $this->startGuestChat();
        $this->inviteGuest();
        $this->ask('join', 'first');

        $this->app->make(GuestRequestDispatcher::class)->run();
        $this->assertSame('joined', DB::table('journal_guest_requests')->sole()->state);

        $this->travel(61)->minutes();
        $this->app->make(GuestRequestDispatcher::class)->run();

        $this->assertNotNull(DB::table('journal_guest_links')->sole()->ended_at);
    }
}
