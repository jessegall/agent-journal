<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateQuestionReply\CreateQuestionReplyCommand;
use Domain\Chat\Commands\CreateQuestionReply\CreateQuestionReplyHandler;
use Domain\Chat\Data\CreateQuestionReplyData;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\QuestionsStore;

#[Tests(CreateQuestionReplyCommand::class)]
final class CreateQuestionReplyTest extends EngineTestCase
{
    private const string REPLY = 'Postgres';

    public function test_the_question_is_replied_and_the_reply_is_written_in_the_chat(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create(new CreateInboxData('Talk'), [$actor]);
        $questions = $this->domain(QuestionsStore::class);
        $question = $questions->create($actor, new CreateQuestionData('Which database?', 'Postgres or SQLite.'));
        $data = new CreateQuestionReplyData(self::REPLY);

        $message = $this->dispatch(new CreateQuestionReplyCommand($actor->getKey(), $chat->id, $question->id, $data));

        $replied = $questions->findOrFail($question->id);
        $this->assertSame([QuestionStatus::Answered, self::REPLY], [$replied->status, $replied->answer->get()]);
        $this->assertSame(CreateQuestionReplyHandler::replyTextOf($question->number, self::REPLY), $message->body);
    }
}
