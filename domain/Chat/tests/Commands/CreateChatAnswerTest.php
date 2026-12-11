<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateChatAnswer\CreateChatAnswerCommand;
use Domain\Chat\Commands\CreateChatAnswer\CreateChatAnswerHandler;
use Domain\Chat\Data\CreateChatAnswerData;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\QuestionsStore;

#[Tests(CreateChatAnswerCommand::class)]
final class CreateChatAnswerTest extends EngineTestCase
{
    private const string ANSWER = 'Postgres';

    public function test_the_question_is_answered_and_the_answer_is_written_in_the_chat(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create($actor, new CreateInboxData('Talk'), [$actor]);
        $questions = $this->domain(QuestionsStore::class);
        $question = $questions->create($actor, new CreateQuestionData('Which database?', 'Postgres or SQLite.'));
        $data = new CreateChatAnswerData(self::ANSWER);

        $message = $this->dispatch(new CreateChatAnswerCommand($actor->getKey(), $chat->id, $question->id, $data));

        $answered = $questions->findOrFail($question->id);
        $this->assertSame([QuestionStatus::Answered, self::ANSWER], [$answered->status, $answered->answer->get()]);
        $this->assertSame(CreateChatAnswerHandler::answerTextOf($question->number, self::ANSWER), $message->body);
    }
}
