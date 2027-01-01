<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\JournalLinks\Http\Extensions\GuestNotificationAction;
use Domain\JournalLinks\Tests\Support\SeedsGuestChats;
use Domain\Notifications\NotificationsDomain;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GuestNotificationAction::class)]
#[RequiresOptionalDomain(NotificationsDomain::class)]
final class GuestNotificationActionTest extends EngineTestCase
{
    use SeedsGuestChats;

    public function test_it_offers_to_end_a_standing_link_to_who_may_invite(): void
    {
        $this->startGuestChat();
        $this->inviteGuest();
        $link = DB::table('journal_guest_links')->sole()->id;

        $this->current()->actAs($this->host);
        $this->assertTrue($this->app->make(GuestNotificationAction::class)->actionFor($link)->isDefined());

        $this->current()->actAs($this->agent);
        $this->assertTrue($this->app->make(GuestNotificationAction::class)->actionFor($link)->isEmpty());
    }
}
