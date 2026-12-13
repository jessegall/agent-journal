<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\RecordChatMarkReply\RecordChatMarkReplyCommand;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Tests\Support\SeedsChatQuestions;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Questions\Models\Question;

#[Tests(RecordChatMarkReplyCommand::class)]
final class RecordChatMarkReplyTest extends EngineTestCase
{
    use SeedsChatQuestions;

    public function test_the_mark_keeps_the_message_that_holds_the_reply(): void
    {
        $chat = $this->chatOf($this->actor());
        $question = $this->question();
        $mark = ChatMark::query()->ofRecord(RecordReference::to(Question::class, $question->id))->option()->get();
        $message = $this->domain(InboxesApi::class)->createMessage($chat->id, CreateMessageData::from(['body' => 'Postgres']));

        $this->dispatch(new RecordChatMarkReplyCommand($mark->id, $message->id));

        $this->assertSame($message->id, ChatMark::query()->findOrFail($mark->id)->answer_message_id->get());
    }
}
