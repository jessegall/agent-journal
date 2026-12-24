<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use Domain\JournalLinks\Commands\ChangeLinkWork\ChangeLinkWorkCommand;
use Domain\JournalLinks\Data\ChangeLinkWorkData;
use Domain\JournalLinks\Events\LinkWorkChanged;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ChangeLinkWorkCommand::class)]
final class ChangeLinkWorkTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_agents_may_work_in_the_chat_from_the_choice_on_until_it_is_taken_back(): void
    {
        $link = $this->hostLink($this->actor());

        $this->recordEvents();

        $this->assertFalse($link->is_work_allowed);

        $this->dispatch(new ChangeLinkWorkCommand($link->id, ChangeLinkWorkData::new(true)));

        $this->assertTrue($link->refresh()->is_work_allowed);

        $this->dispatch(new ChangeLinkWorkCommand($link->id, ChangeLinkWorkData::new(false)));

        $this->assertFalse($link->refresh()->is_work_allowed);
        $this->assertRaisedTimes(LinkWorkChanged::class, 2);
    }
}
