<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\JournalLinks\Commands\ReceiveExchange\ReceiveExchangeCommand;
use Domain\JournalLinks\Data\Contract\ChangeData;
use Domain\JournalLinks\Data\Contract\ExchangeData;
use Domain\JournalLinks\Data\Contract\JournalNameData;
use Domain\JournalLinks\Data\Contract\MemberData;
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ReceiveExchangeCommand::class)]
final class ReceiveExchangeTest extends EngineTestCase
{
    use SeedsJournalLinks;

    private const string WRITER = '01MAHFKM28G9R3SVPBA2RK6HR3';

    public function test_a_change_that_comes_twice_is_written_once(): void
    {
        $link = $this->hostLink($this->actor());

        $written = new ChangeData(
            1,
            'message.written',
            '01MAHFKM28G9R3SVPBA2RK6HR5',
            writer: self::WRITER,
            body: 'Does it work?',
        );

        $this->dispatch(new ReceiveExchangeCommand($link->id, $this->exchangeWith($written)));
        $this->dispatch(new ReceiveExchangeCommand($link->id, $this->exchangeWith($written)));

        $messages = $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($link->inbox_id->get()));

        $this->assertSame(['Does it work?'], $messages->pluck('body')->values()->all());
        $this->assertSame(1, $link->refresh()->received_number);
    }

    public function test_the_end_told_there_ends_the_link_here(): void
    {
        $link = $this->hostLink($this->actor());

        $this->dispatch(new ReceiveExchangeCommand($link->id, $this->exchangeWith(ChangeData::ended(1))));

        $this->assertSame(JournalLinkStatus::Ended, $link->refresh()->state);
    }

    /**
     * What the other journal sends with this change.
     */
    private function exchangeWith(ChangeData $change): ExchangeData
    {
        $name = JournalNameData::from(['name' => 'Journal of Grace']);

        return new ExchangeData($name, [new MemberData(self::WRITER, 'Grace')], changes: [$change]);
    }
}
