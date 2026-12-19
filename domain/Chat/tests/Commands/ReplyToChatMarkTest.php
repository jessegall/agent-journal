<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\ReplyToChatMark\ReplyToChatMarkCommand;
use Domain\Chat\Data\ReplyToChatMarkData;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Tests\Support\SeedsChatQuestions;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Questions\Models\Question;

#[CommandTest(ReplyToChatMarkCommand::class)]
final class ReplyToChatMarkTest extends EngineTestCase
{
    use ResolvesMessages;
    use SeedsChatQuestions;

    public function test_the_reply_is_written_once_and_kept_on_the_mark(): void
    {
        $chat = $this->chatOf($this->actor());
        $question = $this->question();
        $mark = ChatMark::query()->forRecord(RecordReference::to(Question::class, $question->id))->option()->get();
        $data = ReplyToChatMarkData::from(['body' => 'Postgres']);

        $this->dispatch(new ReplyToChatMarkCommand($mark->id, $data));
        $this->dispatch(new ReplyToChatMarkCommand($mark->id, $data));

        $messages = $this->messagesIn($chat->id);

        $this->assertCount(1, $messages);
        $this->assertSame('Postgres', $messages[0]->body);

        $chatMark = ChatMark::query()->findOrFail($mark->id);

        $this->assertTrue($chatMark->holdsReply());
    }
}
