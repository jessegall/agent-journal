<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\JournalLinks\Commands\ReceiveExchange\ReceiveExchangeCommand;
use Domain\JournalLinks\Data\Contract\ChangeData;
use Domain\JournalLinks\Data\Contract\ExchangeData;
use Domain\JournalLinks\Data\Contract\JournalNameData;
use Domain\JournalLinks\Data\Contract\MemberData;
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ReceiveExchangeCommand::class)]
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

    #[WritesRecords('a message that was deleted here before the other journal answered it')]
    public function test_an_answer_to_a_message_that_is_gone_here_comes_in_and_what_follows_too(): void
    {
        $link = $this->hostLink($this->actor());
        $first = self::written(1, '01MAHFKM28G9R3SVPBA2RK6HR5', 'Does it work?');
        $answer = self::written(2, '01MAHFKM28G9R3SVPBA2RK6HR6', 'It does.', repliesTo: '01MAHFKM28G9R3SVPBA2RK6HR5');
        $last = self::written(3, '01MAHFKM28G9R3SVPBA2RK6HR7', 'Shall we go on?');

        $this->dispatch(new ReceiveExchangeCommand($link->id, $this->exchangeWith($first)));

        DB::table('messages')->where('inbox_id', $link->inbox_id->get())->delete();

        $this->dispatch(new ReceiveExchangeCommand($link->id, $this->exchangeWith($answer)));
        $this->dispatch(new ReceiveExchangeCommand($link->id, $this->exchangeWith($last)));

        $messages = $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($link->inbox_id->get()));

        $this->assertEqualsCanonicalizing(['It does.', 'Shall we go on?'], $messages->pluck('body')->values()->all());
        $this->assertSame(3, $link->refresh()->received_number);
    }

    public function test_who_was_taken_out_of_the_chat_writes_nothing_into_it_any_more(): void
    {
        $link = $this->hostLink($this->actor());
        $first = self::written(1, '01MAHFKM28G9R3SVPBA2RK6HR5', 'Does it work?');
        $later = self::written(2, '01MAHFKM28G9R3SVPBA2RK6HR6', 'I am still here.');
        $inboxId = $link->inbox_id->get();

        $this->dispatch(new ReceiveExchangeCommand($link->id, $this->exchangeWith($first)));

        $writer = $link->refresh()->memberWithRemoteId(self::WRITER)->get();

        $this->dispatch(new RemoveInboxMemberCommand($inboxId, $writer->actor_id));
        $this->dispatch(new ReceiveExchangeCommand($link->id, $this->exchangeWith($later)));

        $messages = $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($inboxId));

        $this->assertSame(['Does it work?'], $messages->pluck('body')->values()->all());
        $this->assertSame(2, $link->refresh()->received_number);
    }

    public function test_the_end_told_there_ends_the_link_here(): void
    {
        $link = $this->hostLink($this->actor());

        $this->dispatch(new ReceiveExchangeCommand($link->id, $this->exchangeWith(ChangeData::ended(1))));

        $this->assertSame(JournalLinkStatus::Ended, $link->refresh()->state);
    }

    /**
     * A message somebody wrote in the other journal.
     */
    private static function written(int $number, string $id, string $body, string $repliesTo = ''): ChangeData
    {
        return new ChangeData(
            $number,
            'message.written',
            $id,
            writer: self::WRITER,
            body: $body,
            repliesTo: $repliesTo,
        );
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
