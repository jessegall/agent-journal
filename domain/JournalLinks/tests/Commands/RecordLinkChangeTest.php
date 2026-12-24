<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use Domain\JournalLinks\Commands\LeaveJournalLink\LeaveJournalLinkCommand;
use Domain\JournalLinks\Commands\RecordLinkChange\RecordLinkChangeCommand;
use Domain\JournalLinks\Dto\NewLinkChange;
use Domain\JournalLinks\Enums\LinkChangeType;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RecordLinkChangeCommand::class)]
final class RecordLinkChangeTest extends EngineTestCase
{
    use SeedsJournalLinks;

    private const string MESSAGE = '01MAHFKM28G9R3SVPBA2RK6HR5';

    public function test_a_change_the_other_journal_understands_waits_once_until_it_is_sent(): void
    {
        $link = $this->hostLink($this->actor());

        $link->known_types = ['message.written'];

        $link->save();

        $written = new NewLinkChange(LinkChangeType::Written, self::MESSAGE, 1);

        $this->dispatch(new RecordLinkChangeCommand($link->id, $written));
        $this->dispatch(new RecordLinkChangeCommand($link->id, $written));

        $this->dispatch(new RecordLinkChangeCommand(
            $link->id,
            new NewLinkChange(LinkChangeType::Read, self::MESSAGE, 1),
        ));

        $this->assertSame(1, $link->refresh()->last_number);
        $this->assertSame([LinkChangeType::Written], $link->linkChanges()->pluck('type')->all());

        $this->dispatch(new LeaveJournalLinkCommand($link->id));
        $this->dispatch(new RecordLinkChangeCommand($link->id, $written));

        $this->assertSame(0, $link->linkChanges()->count());
    }
}
