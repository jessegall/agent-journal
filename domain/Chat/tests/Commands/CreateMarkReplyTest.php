<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateMarkReply\CreateMarkReplyCommand;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Tests\Support\SeedsChatQuestions;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Tests\Support\ReadsMessages;
use Domain\Questions\Models\Question;

#[CommandTest(CreateMarkReplyCommand::class)]
final class CreateMarkReplyTest extends EngineTestCase
{
    use ReadsMessages;
    use SeedsChatQuestions;

    public function test_the_reply_is_written_once_and_kept_on_the_mark(): void
    {
        $chat = $this->chatOf($this->actor());
        $question = $this->question();
        $mark = ChatMark::query()->ofRecord(RecordReference::to(Question::class, $question->id))->option()->get();
        $data = CreateMessageData::from(['body' => 'Postgres']);

        $this->dispatch(new CreateMarkReplyCommand($mark->id, $data));
        $this->dispatch(new CreateMarkReplyCommand($mark->id, $data));

        $messages = $this->messagesIn($chat->id);

        $this->assertCount(1, $messages);
        $this->assertSame('Postgres', $messages[0]->body);
        $this->assertTrue(ChatMark::query()->findOrFail($mark->id)->holdsReply());
    }
}
