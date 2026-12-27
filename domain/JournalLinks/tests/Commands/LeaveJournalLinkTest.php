<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use App\Http\Actions\ReaderActionAddress;
use Domain\JournalLinks\Commands\LeaveJournalLink\LeaveJournalLinkCommand;
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Enums\LinkEnding;
use Domain\JournalLinks\Events\JournalLinkEnded;
use Domain\JournalLinks\Jobs\ExchangeWithHost;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(LeaveJournalLinkCommand::class)]
final class LeaveJournalLinkTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_leaving_twice_ends_the_link_once_and_a_host_calls_nobody(): void
    {
        Queue::fake([ExchangeWithHost::class]);

        $link = $this->hostLink($this->actor());

        $this->recordEvents();

        $this->dispatch(new LeaveJournalLinkCommand($link->id));
        $this->dispatch(new LeaveJournalLinkCommand($link->id));

        $this->assertSame(JournalLinkStatus::Ended, $link->refresh()->state);
        $this->assertSame(LinkEnding::Here, $link->ending->get());
        $this->assertRaisedTimes(JournalLinkEnded::class, 1);

        Queue::assertNotPushed(ExchangeWithHost::class);
    }

    public function test_the_owner_leaves_the_chat_from_its_page_and_stays_there(): void
    {
        Queue::fake([ExchangeWithHost::class]);

        $link = $this->hostLink($this->actor());

        $this->from(route('chats.index'))
            ->post(ReaderActionAddress::of(LeaveJournalLinkCommand::class, $link->id))
            ->assertRedirect(route('chats.index'));

        $this->assertSame(JournalLinkStatus::Ended, $link->refresh()->state);
    }
}
