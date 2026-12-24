<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use Domain\JournalLinks\Commands\LeaveJournalLink\LeaveJournalLinkCommand;
use Domain\JournalLinks\Commands\MarkLinkAway\MarkLinkAwayCommand;
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(MarkLinkAwayCommand::class)]
final class MarkLinkAwayTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_only_a_link_that_works_goes_away(): void
    {
        $link = $this->hostLink($this->actor());

        $this->dispatch(new MarkLinkAwayCommand($link->id));

        $this->assertSame(JournalLinkStatus::Away, $link->refresh()->state);

        $this->dispatch(new LeaveJournalLinkCommand($link->id));
        $this->dispatch(new MarkLinkAwayCommand($link->id));

        $this->assertSame(JournalLinkStatus::Ended, $link->refresh()->state);
    }
}
