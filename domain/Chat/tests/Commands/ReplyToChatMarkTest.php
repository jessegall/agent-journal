<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\ReplyToChatMark\ReplyToChatMarkCommand;
use Domain\Chat\Data\ReplyToChatMarkData;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Tests\Support\SeedsChatQuestions;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Questions\Models\Question;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ReplyToChatMarkCommand::class)]
final class ReplyToChatMarkTest extends EngineTestCase
{
    use ResolvesMessages;
    use SeedsChatQuestions;
    use SeedsInbox;

    public function test_the_reply_is_written_once_and_kept_on_the_mark(): void
    {
        $chat = $this->chatOf($this->actor());
        $question = $this->question();
        $record = RecordReference::to(Question::class, $question->id);
        $data = ReplyToChatMarkData::new('Postgres');

        $this->dispatch(new ReplyToChatMarkCommand($chat->id, $record, $data));
        $this->dispatch(new ReplyToChatMarkCommand($chat->id, $record, $data));

        $messages = $this->messagesIn($chat->id);

        $this->assertCount(1, $messages);
        $this->assertSame('Postgres', $messages[0]->body);

        $this->assertTrue(ChatMark::query()->inInbox($chat->id)->forRecord($record)->sole()->holdsReply());
    }

    public function test_a_chat_without_a_mark_of_the_record_gets_no_reply(): void
    {
        $actor = $this->actor();
        $this->chatOf($actor);
        $question = $this->question();
        $other = $this->openInbox('Elsewhere', $actor);
        $record = RecordReference::to(Question::class, $question->id);
        $data = ReplyToChatMarkData::new('Postgres');

        $reply = $this->dispatch(new ReplyToChatMarkCommand($other->id, $record, $data));

        $this->assertTrue($reply->isEmpty());
        $this->assertCount(0, $this->messagesIn($other->id));
    }
}
