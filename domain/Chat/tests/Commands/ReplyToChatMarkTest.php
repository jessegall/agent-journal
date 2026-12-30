<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\MarkAndDockRecord\MarkAndDockRecordCommand;
use Domain\Chat\Commands\ReplyToChatMark\ReplyToChatMarkCommand;
use Domain\Chat\Data\ReplyToChatMarkData;
use Domain\Chat\Docking\ImmediateDockable;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReplyToChatMarkCommand::class)]
final class ReplyToChatMarkTest extends EngineTestCase
{
    use ResolvesMessages;
    use SeedsDockItems;

    public function test_the_reply_is_written_once_and_kept_on_the_mark(): void
    {
        $inboxId = $this->workingChat();
        $record = RecordReference::fromText($this->bookmarkRecord());
        $data = ReplyToChatMarkData::new('Postgres');

        $this->dispatch(new MarkAndDockRecordCommand($inboxId, new ImmediateDockable($record, isWaiting: true)));

        $this->dispatch(new ReplyToChatMarkCommand($inboxId, [$record], $data));
        $this->dispatch(new ReplyToChatMarkCommand($inboxId, [$record], $data));

        $messages = $this->messagesIn($inboxId);

        $this->assertCount(1, $messages);
        $this->assertSame('Postgres', $messages[0]->body);

        $this->assertTrue(ChatMark::query()->inInbox($inboxId)->forRecord($record)->sole()->holdsReply());
    }

    public function test_several_records_get_one_message_that_each_mark_keeps(): void
    {
        $inboxId = $this->workingChat();
        $records = array_map(fn (): RecordReference => RecordReference::fromText($this->bookmarkRecord()), range(1, 3));

        foreach ($records as $record) {
            $this->dispatch(new MarkAndDockRecordCommand($inboxId, new ImmediateDockable($record, isWaiting: true)));
        }

        $this->dispatch(new ReplyToChatMarkCommand($inboxId, $records, ReplyToChatMarkData::new('Postgres')));

        $marks = ChatMark::query()->inInbox($inboxId)->get();

        $this->assertCount(1, $this->messagesIn($inboxId));
        $this->assertCount(3, $marks);
        $this->assertTrue($marks->every(static fn (ChatMark $mark): bool => $mark->holdsReply()));
    }

    public function test_a_chat_without_a_mark_of_the_record_gets_no_reply(): void
    {
        $other = $this->openInbox('Elsewhere', $this->actor());
        $record = RecordReference::fromText($this->bookmarkRecord());
        $data = ReplyToChatMarkData::new('Postgres');

        $this->dispatch(new ReplyToChatMarkCommand($other->id, [$record], $data));

        $this->assertCount(0, $this->messagesIn($other->id));
    }
}
