<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateChatQuestionAnswer\CreateChatQuestionAnswerCommand;
use Domain\Chat\Commands\CreateChatQuestionAnswer\CreateChatQuestionAnswerHandler;
use Domain\Chat\Data\CreateChatQuestionAnswerData;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\QuestionsStore;

#[Tests(CreateChatQuestionAnswerCommand::class)]
final class CreateChatQuestionAnswerTest extends EngineTestCase
{
    private const string ANSWER = 'Postgres';

    public function test_the_question_is_answered_and_the_answer_is_written_in_the_chat(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $questions = $this->domain(QuestionsStore::class);

        $question = $questions->create($actor, CreateQuestionData::from([
            'title' => 'Which database?',
            'context' => 'Postgres or SQLite.',
        ]));

        $data = CreateChatQuestionAnswerData::from(['answer' => self::ANSWER]);

        $message = $this->dispatch(new CreateChatQuestionAnswerCommand($actor->getKey(), $chat->id, $question->id, $data));

        $answered = $questions->findOrFail($question->id);
        $this->assertSame([QuestionStatus::Answered, self::ANSWER], [$answered->status, $answered->answer->get()]);
        $this->assertSame(CreateChatQuestionAnswerHandler::answerTextOf($question->number, self::ANSWER), $message->body);
    }
}
