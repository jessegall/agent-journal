<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\JournalLinks\Http\Extensions\GuestMoments;
use Domain\Chat\ChatDomain;
use Domain\JournalLinks\Tests\Support\SeedsGuestChats;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GuestMoments::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class GuestMomentsTest extends EngineTestCase
{
    use SeedsGuestChats;

    public function test_it_draws_who_joined_and_nothing_for_a_link_nobody_took(): void
    {
        $this->startGuestChat();
        $this->inviteGuest();
        $linkId = DB::table('journal_guest_links')->sole()->id;

        $this->assertSame([], $this->app->make(GuestMoments::class)->momentsOf([$linkId]));

        $this->take('join', self::SESSION);

        $moments = $this->app->make(GuestMoments::class)->momentsOf([$linkId]);

        $this->assertArrayHasKey($linkId, $moments);
    }
}
