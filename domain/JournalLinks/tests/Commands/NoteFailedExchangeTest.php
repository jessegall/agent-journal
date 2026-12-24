<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use Domain\JournalLinks\Commands\LeaveJournalLink\LeaveJournalLinkCommand;
use Domain\JournalLinks\Commands\NoteFailedExchange\NoteFailedExchangeCommand;
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(NoteFailedExchangeCommand::class)]
final class NoteFailedExchangeTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_the_other_journal_is_away_after_several_failed_tries_and_not_after_one(): void
    {
        $link = $this->hostLink($this->actor());

        $this->dispatch(new NoteFailedExchangeCommand($link->id));

        $this->assertSame(JournalLinkStatus::Active, $link->refresh()->state);

        for ($tried = 0; $tried < 5; $tried++) {
            $this->dispatch(new NoteFailedExchangeCommand($link->id));
        }

        $this->assertSame(JournalLinkStatus::Away, $link->refresh()->state);
    }

    public function test_a_link_that_ended_counts_no_tries(): void
    {
        $link = $this->hostLink($this->actor());

        $this->dispatch(new LeaveJournalLinkCommand($link->id));
        $this->dispatch(new NoteFailedExchangeCommand($link->id));

        $this->assertSame(0, $link->refresh()->failed_tries);
    }
}
