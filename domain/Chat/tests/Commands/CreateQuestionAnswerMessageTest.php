<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateQuestionAnswerMessage\CreateQuestionAnswerMessageCommand;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Tests\Support\SeedsChatQuestions;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Questions\Models\Question;

#[CommandTest(CreateQuestionAnswerMessageCommand::class)]
final class CreateQuestionAnswerMessageTest extends EngineTestCase
{
    use SeedsChatQuestions;

    public function test_the_answer_is_written_once_and_kept_on_the_mark(): void
    {
        $chat = $this->chatOf($this->actor());
        $question = $this->question();
        $mark = ChatMark::query()->ofRecord(RecordReference::to(Question::class, $question->id))->option()->get();
        $data = CreateMessageData::from(['body' => 'Postgres']);

        $this->dispatch(new CreateQuestionAnswerMessageCommand($mark->id, $data));
        $this->dispatch(new CreateQuestionAnswerMessageCommand($mark->id, $data));

        $this->assertDatabaseCount('messages', 1);
        $this->assertDatabaseHas('messages', ['inbox_id' => $chat->id, 'body' => 'Postgres']);
        $this->assertTrue(ChatMark::query()->findOrFail($mark->id)->holdsReply());
    }
}
